# 03 — Database Architecture & Physical ERD (Cloudie Glow)

Dokumen ini mendeskripsikan arsitektur database MySQL/MariaDB untuk aplikasi **Cloudie Glow — SPK Pemilihan Facial Wash untuk Kulit Berminyak Menggunakan AHP dan SAW**.

## 1. Prinsip Arsitektur Data

1. **Shared Master Data & Decision Matrix:** Data 30 produk (`A1`–`A30`), 29 brand, 5 kriteria (`C1`–`C5`), serta matriks keputusan bersama (`product_evaluations`) digunakan secara bersama oleh seluruh konsumen dan narasumber. Sistem **tidak pernah** menggandakan 30 produk baru untuk setiap konsumen.
2. **Data Versioning:** Setiap penilaian matriks keputusan terikat pada `dataset_version_id`. Perubahan nilai alternatif di masa depan atau versi baru tidak merusak riwayat sesi perhitungan AHP/SAW sebelumnya.
3. **Pemisahan Sesi Perhitungan & Privasi Konsumen:**
   - Setiap sesi AHP (`ahp_sessions`) dan sesi SAW (`saw_sessions`) memiliki identitas kode unik (`session_code`).
   - Data wawancara asli N2 (`AHP-N2-RAW-ORIGINAL`) dan data revisi N2 (`AHP-N2-REVISED`) disimpan sebagai dua sesi terpisah.
   - Sesi konsumen (`consumer_sessions`) menggunakan `session_token` acak kriptografis 64 karakter hex (`random_bytes(32)`) dan **tidak menyimpan data pribadi konsumen**.
4. **Kejujuran Status Verifikasi:** Data yang belum tersedia di workbook (seperti harga aktual Rupiah, volume kemasan, daftar komposisi terverifikasi, dan foto berlisensi) disimpan sebagai `NULL`, sementara status verifikasi produk dicatat sebagai `partial_needs_verification` dan rubrik usulan dicatat sebagai `draft`.

## 2. Physical Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    USERS ||--o{ DATASET_VERSIONS : "creates"
    USERS ||--o{ PRODUCT_EVALUATIONS : "updates"
    USERS ||--o{ AHP_SESSIONS : "creates_or_approves"
    USERS ||--o{ SAW_SESSIONS : "creates_or_approves"
    USERS ||--o{ APP_SETTINGS : "updates"

    BRANDS ||--o{ PRODUCTS : "owns"
    PRODUCTS ||--o{ PRODUCT_EVALUATIONS : "evaluated_in"
    PRODUCTS ||--o{ DATA_SOURCES : "referenced_by"
    PRODUCTS ||--o{ SAW_DETAILS : "scored_in"
    PRODUCTS ||--o{ RANKING_RESULTS : "ranked_in"

    CRITERIA ||--o{ CRITERION_SCALES : "has_rubric"
    CRITERIA ||--o{ PRODUCT_EVALUATIONS : "measures"
    CRITERIA ||--o{ DATA_SOURCES : "referenced_by"
    CRITERIA ||--o{ PAIRWISE_COMPARISONS : "row_and_col"
    CRITERIA ||--o{ CRITERION_WEIGHTS : "weighted_as"
    CRITERIA ||--o{ SAW_DETAILS : "normalized_in"
    CRITERIA ||--o{ RANKING_RESULTS : "dominant_for"

    DATASET_VERSIONS ||--o{ PRODUCT_EVALUATIONS : "contains"
    DATASET_VERSIONS ||--o{ CONSUMER_SESSIONS : "uses"
    DATASET_VERSIONS ||--o{ SAW_SESSIONS : "evaluated_on"

    RESPONDENTS ||--o{ AHP_SESSIONS : "provides"
    CONSUMER_SESSIONS ||--o| CONSUMER_PREFERENCES : "has"
    CONSUMER_SESSIONS ||--o| AHP_SESSIONS : "produces_personal"
    CONSUMER_SESSIONS ||--o| SAW_SESSIONS : "produces_personal"

    AHP_SESSIONS ||--o{ PAIRWISE_COMPARISONS : "contains_matrix"
    AHP_SESSIONS ||--o{ CRITERION_WEIGHTS : "produces_weights"
    AHP_SESSIONS ||--o{ AHP_SESSION_MEMBERS : "parent_aij"
    AHP_SESSIONS ||--o{ AHP_SESSION_MEMBERS : "member_source"
    AHP_SESSIONS ||--o{ SAW_SESSIONS : "supplies_weights_to"

    SAW_SESSIONS ||--o{ SAW_DETAILS : "stores_normalization"
    SAW_SESSIONS ||--o{ RANKING_RESULTS : "stores_ranking"
```

## 3. Ringkasan 19 Tabel Inti & Constraint

| No | Tabel | Fungsi Utama | Unique Constraints / Key Indexes |
|---:|---|---|---|
| 1 | `users` | Akun administrator aplikasi (`role`, `is_active`) | `email` (unique), `(role, is_active)` |
| 2 | `brands` | Master 29 brand nyata produk facial wash | `name` (unique), `slug` (unique) |
| 3 | `products` | Master 30 alternatif (`A1`–`A30`), harga aktual opsional (`NULL` jika belum ada), status verifikasi | `code` (unique), `slug` (unique), `numeric_order` (index) |
| 4 | `criteria` | Master 5 kriteria (`C1`–`C5`), atribut `benefit`/`cost`, rentang skala, status rubrik | `code` (unique) |
| 5 | `criterion_scales` | Rubrik penilaian setiap kriteria (status `draft` untuk usulan) | `(criterion_id, score)` (unique), `(criterion_id, code)` (unique) |
| 6 | `respondents` | Data narasumber teranonimisasi (`N1`, `N2`) & status konfirmasi ulang | `code` (unique), `confirmation_status` (index) |
| 7 | `dataset_versions` | Versioning matriks keputusan (`DS-2026-V1-BASELINE`, dst.) | `version_code` (unique), `is_current` (index) |
| 8 | `product_evaluations` | Matriks keputusan bersama `30 × 5 = 150` nilai per versi dataset | `(dataset_version_id, product_id, criterion_id)` (unique) |
| 9 | `data_sources` | Bukti referensi produk (30 sumber) & jurnal akademik (3 jurnal) | `source_type`, `verification_status` (index) |
| 10 | `consumer_sessions` | Sesi personal konsumen tanpa login dengan token acak 64-hex | `session_token` (unique), `status`, `expires_at` (index) |
| 11 | `consumer_preferences` | Preferensi kebutuhan konsumen (jenis kulit, anggaran, brand, mode ranking) | `consumer_session_id` (unique) |
| 12 | `ahp_sessions` | Header sesi AHP (N1, N2 mentah, N2 revisi, AIJ gabungan, personal konsumen) | `session_code` (unique), `session_type`, `is_consistent`, `is_published` |
| 13 | `pairwise_comparisons` | Sel matriks perbandingan berpasangan $n \times n$ presisi `DOUBLE` penuh | `(ahp_session_id, criterion_row_id, criterion_col_id)` (unique) |
| 14 | `criterion_weights` | Bobot prioritas $W_j$, weighted sum, dan consistency vector per sesi AHP | `(ahp_session_id, criterion_id)` (unique) |
| 15 | `ahp_session_members` | Keterkaitan sesi gabungan AIJ dengan sesi individual narasumber pembentuknya | `(parent_ahp_session_id, member_ahp_session_id)` (unique) |
| 16 | `saw_sessions` | Header eksekusi SAW (terikat pada `dataset_version_id` & `ahp_session_id`) | `session_code` (unique), `session_type`, `is_published` |
| 17 | `saw_details` | Matriks normalisasi $R_{ij}$, pembagi dinamis, dan kontribusi $W_j \times R_{ij}$ | `(saw_session_id, product_id, criterion_id)` (unique) |
| 18 | `ranking_results` | Nilai preferensi $V_i$, peringkat competition ranking, status seri, kriteria dominan | `(saw_session_id, product_id)` (unique), `(saw_session_id, rank_position)` |
| 19 | `app_settings` | Pengaturan tata kelola & status publikasi rekomendasi umum | `key` (unique) |

## 4. File Migrasi & Seeder

- Migrasi:
  - `database/migrations/2026_01_01_000001_add_role_and_status_to_users_table.php`
  - `database/migrations/2026_01_01_000002_create_master_data_tables.php`
  - `database/migrations/2026_01_01_000003_create_spk_calculation_tables.php`
- Seeder (idempoten):
  - `database/seeders/AdminUserSeeder.php`
  - `database/seeders/BaselineDatasetSeeder.php` (membaca langsung `data/verified_baseline_dataset.json`)
  - `database/seeders/DatabaseSeeder.php`
