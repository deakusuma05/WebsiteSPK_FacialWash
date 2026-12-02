# Dokumentasi Sistem Pendukung Keputusan (SPK) — Kombinasi AHP & SAW

Dokumen ini merangkum **alur kerja sistem**, **arsitektur data**, serta **seluruh rumus perhitungan** pada aplikasi **SPK Pemilihan Siswa Berprestasi (Kombinasi Metode AHP dan SAW — Laravel 9)** berdasarkan implementasi langsung pada kode sumber.

---

## 1. Gambaran Umum & Konsep Kombinasi AHP + SAW

Sistem ini digunakan untuk menentukan **peringkat siswa berprestasi** berdasarkan beberapa kriteria (secara default pada seeder berupa 7 mata pelajaran: Pendidikan Agama, PPKn, Bahasa Indonesia, Matematika, IPA, IPS, dan Bahasa Inggris).

Mengapa menggabungkan **AHP** dan **SAW**?

| Metode | Peran di Dalam Sistem | Output Utama |
| :--- | :--- | :--- |
| **AHP** (*Analytical Hierarchy Process*) | Menentukan **bobot kepentingan setiap kriteria** melalui perbandingan berpasangan (*pairwise comparison*) dan menguji konsistensi penilaian. | **Nilai Prioritas / Bobot Kriteria ($W_j$)** yang valid ($CR \le 0{,}1$) |
| **SAW** (*Simple Additive Weighting*) | Menormalisasi nilai setiap siswa pada masing-masing kriteria lalu menghitung **skor preferensi akhir** menggunakan bobot dari AHP. | **Nilai Akhir ($V_i$) & Peringkat Siswa** |

> **Inti Kombinasi:** **AHP mencari bobot kriteria ($W_j$)** secara objektif dan teruji konsistensinya, lalu **SAW menggunakan bobot tersebut** untuk mengolah nilai siswa menjadi ranking akhir.

---

## 2. Alur Kerja Sistem (End-to-End Flow)

```mermaid
flowchart TD
    A["1. Login ke Sistem<br/>(ADMIN / USER)"] --> B["2. Kelola Data Master (ADMIN)<br/>- Data Kelas<br/>- Data Siswa<br/>- Data Kriteria (BENEFIT / COST)"]
    B --> C["3. Input Data Alternatif<br/>Nilai setiap siswa pada tiap kriteria<br/>(Manual / Import Excel)"]
    C --> D["4. Buat Analisis Perbandingan Kriteria<br/>Pilih kriteria yang akan dibandingkan"]
    D --> E["5. Input Nilai Perbandingan Berpasangan (AHP)<br/>Skala Saaty 1 sampai 9"]
    E --> F["6. Hitung Matriks AHP & Bobot Prioritas (Wj)<br/>Simpan ke tabel priority_values"]
    F --> G{"7. Uji Konsistensi AHP<br/>Apakah CR <= 0.1?"}
    G -- "Tidak (CR > 0.1)" --> E
    G -- "Ya (CR <= 0.1)" --> H{"8. Cek Ketersediaan Alternatif<br/>Semua kriteria terisi?"}
    H -- "Belum" --> C
    H -- "Sudah" --> I["9. Normalisasi Matriks Keputusan (SAW)<br/>Hitung pembagi (Max/Min) & nilai Rij"]
    I --> J["10. Perhitungan Nilai Preferensi Akhir (Vi)<br/>Vi = Sum(Wj * Rij)"]
    J --> K["11. Perangkingan Siswa (Urut Terbesar -> Terkecil)<br/>Tampil di Web & Export Excel"]
```

### Hak Akses Pengguna
Berdasarkan [`routes/web.php`](../routes/web.php):
- **Portal Publik (`/`)**: Menampilkan ringkasan statistik jumlah siswa, kriteria, kelas, dan pengguna ([`PortalController.php`](../app/Http/Controllers/PortalController.php)).
- **ADMIN**: Akses penuh — mengelola Master Data (`kriteria`, `student`, `student/kelas`, `users`), mengelola data alternatif, menyimpan perbandingan kriteria (AHP), melihat hasil & detail perhitungan AHP/SAW, serta import/export Excel.
- **USER**: Dapat melihat data alternatif, perbandingan kriteria, hasil AHP, serta tabel normalisasi & perangkingan SAW (tanpa akses CRUD master data dan tanpa tombol simpan perbandingan kriteria).

---

## 3. Struktur Database & Relasi Antar Tabel

```mermaid
erDiagram
    USERS ||--o{ CRITERIA_ANALYSES : "membuat"
    KELAS ||--o{ STUDENTS : "memiliki"
    STUDENTS ||--o{ ALTERNATIVES : "dinilai pada"
    KELAS ||--o{ ALTERNATIVES : "tercatat di"
    CRITERIAS ||--o{ ALTERNATIVES : "menjadi kriteria"
    CRITERIA_ANALYSES ||--o{ CRITERIA_ANALYSIS_DETAILS : "berisi matriks"
    CRITERIAS ||--o{ CRITERIA_ANALYSIS_DETAILS : "criteria_id_first & second"
    CRITERIA_ANALYSES ||--o{ PRIORITY_VALUES : "menghasilkan bobot"
    CRITERIAS ||--o{ PRIORITY_VALUES : "memiliki bobot"
```

| Tabel | Fungsi Utama |
| :--- | :--- |
| `criterias` | Menyimpan daftar kriteria penilaian beserta `kategori` (`BENEFIT` atau `COST`) dan `keterangan`. |
| `kelas` & `students` | Menyimpan data kelas dan daftar siswa yang akan menjadi kandidat alternatif. |
| `alternatives` | Menyimpan nilai mentah (`alternative_value`) tiap siswa (`student_id`) untuk tiap kriteria (`criteria_id`). |
| `criteria_analyses` | Header sesi perhitungan perbandingan kriteria (AHP) yang dibuat oleh user. |
| `criteria_analysis_details` | Menyimpan seluruh sel matriks $n \times n$ perbandingan berpasangan (`criteria_id_first`, `criteria_id_second`, `comparison_value`, `comparison_result`). |
| `priority_values` | Menyimpan **bobot prioritas ($W_j$)** hasil perhitungan AHP per kriteria untuk setiap sesi `criteria_analysis_id`. |

---

## 4. Detail Perhitungan Tahap 1 — Metode AHP (Pembobotan Kriteria)

Implementasi kode berada di:
- Controller: [`CriteriaPerbandinganController.php`](../app/Http/Controllers/Admin/CriteriaPerbandinganController.php)
- Helper filter pasangan: [`bootstrap/helpers.php`](../bootstrap/helpers.php)
- Tampilan & Uji Konsistensi: [`result.blade.php`](../resources/views/pages/admin/kriteria/perbandingan/result.blade.php) dan [`detailr.blade.php`](../resources/views/pages/admin/kriteria/perbandingan/detailr.blade.php)

### Langkah 1: Skala Perbandingan Berpasangan (Skala Saaty)
Pengguna memilih $n$ kriteria, lalu sistem otomatis membentuk $n \times n$ sel matriks pada `criteria_analysis_details`. Melalui helper `filterDetailResults()`, form input ([`input.blade.php`](../resources/views/pages/admin/kriteria/perbandingan/input.blade.php)) hanya menampilkan pasangan segitiga atas (sebanyak $\frac{n(n-1)}{2}$ pasangan) dengan pilihan nilai:

| Nilai | Keterangan Intensitas Kepentingan |
| :---: | :--- |
| `1` | Sama pentingnya |
| `2` | Mendekati sedikit lebih penting |
| `3` | Sedikit lebih penting |
| `4` | Mendekati lebih penting |
| `5` | Lebih penting |
| `6` | Mendekati sangat penting |
| `7` | Sangat penting |
| `8` | Mendekati mutlak sangat penting |
| `9` | Mutlak sangat penting |

### Langkah 2: Pembentukan Matriks Perbandingan Berpasangan ($A$)
Saat form disimpan (`update()` & `_countRestDetails()`), sistem melengkapi seluruh elemen matriks $A = [a_{ij}]$ berukuran $n \times n$:

$$
a_{ij} = \begin{cases}
1, & \text{jika } i = j \text{ (diagonal utama)} \\
v_{ij}, & \text{jika } (i, j) \text{ diinput oleh pengguna} \\
\dfrac{1}{v_{ji}}, & \text{untuk sel kebalikannya (segitiga bawah)}
\end{cases}
$$

- Nilai $a_{ij}$ disimpan pada kolom `comparison_result`.

### Langkah 3: Penjumlahan Setiap Kolom ($S_j$)
Pada fungsi `_getTotalSumPerCriteria()`, setiap kolom $j$ dijumlahkan ke bawah:

$$
S_j = \sum_{i=1}^{n} a_{ij}
$$

### Langkah 4: Normalisasi Matriks & Nilai Prioritas / Bobot Kriteria ($W_i$)
Pada fungsi `_countPriorityValue()`, setiap elemen matriks dibagi dengan jumlah kolomnya masing-masing untuk membentuk matriks normalisasi $N_{ij}$:

$$
N_{ij} = \frac{a_{ij}}{S_j}
$$

Kemudian **Nilai Prioritas (Bobot Kriteria)** $W_i$ diperoleh dari rata-rata setiap baris pada matriks normalisasi:

$$
W_i = \frac{1}{n} \sum_{j=1}^{n} N_{ij}
$$

Nilai $W_i$ inilah yang disimpan ke tabel `priority_values` dan nanti dipakai sebagai bobot pada tahap SAW. *(Jumlah total seluruh bobot $\sum_{i=1}^{n} W_i = 1$)*.

### Langkah 5: Matriks Perkalian Elemen dengan Nilai Prioritas
Pada halaman hasil AHP (`result.blade.php`), setiap elemen matriks perbandingan awal $a_{ij}$ dikalikan dengan nilai prioritas kolomnya ($W_j$), lalu dijumlahkan per baris ($B_i$):

$$
M_{ij} = a_{ij} \times W_j
$$

$$
B_i = \sum_{j=1}^{n} M_{ij}
$$

### Langkah 6: Menghitung Nilai Eigen / Lambda ($\lambda_{\max}$)
Untuk setiap kriteria $i$, nilai $\lambda_i$ dihitung dari hasil bagi jumlah baris $B_i$ dengan nilai prioritas $W_i$, kemudian dicari rata-ratanya untuk mendapatkan $\lambda_{\max}$:

$$
\lambda_i = \frac{B_i}{W_i}
$$

$$
\lambda_{\max} = \frac{1}{n} \sum_{i=1}^{n} \lambda_i
$$

### Langkah 7: Uji Konsistensi ($CI$ dan $CR$)
1. **Indeks Konsistensi (*Consistency Index / CI*)**:
   $$
   CI = \frac{\lambda_{\max} - n}{n - 1}
   $$

2. **Nilai Konsistensi Random (*Random Index / RC*)** sesuai array `$ruleRC` di `CriteriaPerbandinganController.php`:

| Jumlah Kriteria ($n$) | 1 | 2 | 3 | 4 | 5 | 6 | 7 | 8 | 9 | 10 | 11 | 12 | 13 | 14 | 15 |
| :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **Nilai $RC$** | 0.00 | 0.00 | 0.58 | 0.90 | 1.12 | 1.24 | 1.32 | 1.41 | 1.45 | 1.49 | 1.51 | 1.48 | 1.56 | 1.57 | 1.59 |

3. **Rasio Konsistensi (*Consistency Ratio / CR*)**:
   $$
   CR = \begin{cases}
   \dfrac{CI}{RC}, & \text{jika } RC \neq 0 \\
   0, & \text{jika } RC = 0
   \end{cases}
   $$

4. **Aturan Validitas**:
   - Jika **$CR \le 0{,}1$** → Penilaian **KONSISTEN** (valid) dan tombol **Lihat Perangkingan** aktif.
   - Jika **$CR > 0{,}1$** → Penilaian **TIDAK KONSISTEN**, sistem menampilkan peringatan merah dan meminta pengguna menginput ulang perbandingan kriteria.

---

## 5. Detail Perhitungan Tahap 2 — Metode SAW (Normalisasi & Perangkingan)

Implementasi kode berada di:
- Model Pembagi & Alternatif: [`Alternative.php`](../app/Models/Alternative.php)
- Controller Perangkingan: [`RankingController.php`](../app/Http/Controllers/Admin/RankingController.php)
- Tampilan Detail SAW: [`detailr.blade.php`](../resources/views/pages/admin/rank/detailr.blade.php) dan [`final.blade.php`](../resources/views/pages/admin/rank/final.blade.php)

### Langkah 1: Penentuan Nilai Pembagi ($D_j$)
Pada fungsi `Alternative::getDividerByCriteria()`, untuk setiap kriteria $j$ dicari nilai pembagi dari seluruh nilai siswa ($X_{ij}$) bergantung pada atribut/kategori kriteria:

$$
D_j = \begin{cases}
\max_i(X_{ij}), & \text{jika kriteria bertipe } \text{BENEFIT} \\
\min_i(X_{ij}), & \text{jika kriteria bertipe } \text{COST}
\end{cases}
$$

- **BENEFIT**: Semakin besar nilai semakin baik (misal: nilai mata pelajaran).
- **COST**: Semakin kecil nilai semakin baik (misal: jumlah ketidakhadiran/pelanggaran).

### Langkah 2: Normalisasi Matriks Keputusan ($R_{ij}$)
Pada fungsi `RankingController::_hitungNormalisasi()`, setiap nilai mentah siswa $i$ pada kriteria $j$ ($X_{ij}$) dinormalisasi menjadi rentang $[0, 1]$:

$$
R_{ij} = \begin{cases}
\dfrac{X_{ij}}{\max_i(X_{ij})}, & \text{jika kriteria } j \text{ bertipe } \text{BENEFIT} \\[10pt]
\dfrac{\min_i(X_{ij})}{X_{ij}}, & \text{jika kriteria } j \text{ bertipe } \text{COST}
\end{cases}
$$

### Langkah 3: Menghitung Nilai Preferensi Akhir ($V_i$)
Pada fungsi `RankingController::_finalRanking()`, nilai ternormalisasi $R_{ij}$ dikalikan dengan **bobot prioritas AHP ($W_j$)** dari tabel `priority_values`, lalu dijumlahkan untuk seluruh kriteria:

$$
V_i = \sum_{j=1}^{n} \left( W_j \times R_{ij} \right)
$$

### Langkah 4: Perangkingan Akhir
Seluruh siswa diurutkan secara **menurun (descending)** berdasarkan nilai $V_i$ tertinggi menggunakan `usort`:
- Siswa dengan nilai **$V_i$ terbesar** menempati **Peringkat 1**.
- Hasil ranking dapat dilihat ringkas di menu **Ranking Siswa** (`/dashboard/ranking/student/{id}`), dilihat rincian rumusnya di **Perhitungan SAW** (`/dashboard/ranking/student/detailr/{id}`), dan diunduh ke Excel via `/dashboard/ranking/export/{id}`.

---

## 6. Contoh Simulasi Perhitungan Mini

Misalkan ada **3 kriteria** (semua `BENEFIT`): **C1 (Matematika)**, **C2 (IPA)**, **C3 (B. Inggris)**, dan **2 siswa**: **Andi** dan **Budi**.

### A. Tahap AHP (Mencari Bobot $W_j$)
Misalkan input perbandingan berpasangan:
- C1 vs C2 = `3` (Matematika sedikit lebih penting dari IPA)
- C1 vs C3 = `5` (Matematika lebih penting dari B. Inggris)
- C2 vs C3 = `2` (IPA mendekati sedikit lebih penting dari B. Inggris)

**1. Matriks Perbandingan Berpasangan & Jumlah Kolom:**

| Kriteria | C1 | C2 | C3 |
| :--- | :---: | :---: | :---: |
| **C1** | 1.00 | 3.00 | 5.00 |
| **C2** | 0.33 | 1.00 | 2.00 |
| **C3** | 0.20 | 0.50 | 1.00 |
| **Jumlah ($S_j$)** | **1.53** | **4.50** | **8.00** |

**2. Normalisasi Matriks & Nilai Prioritas ($W_i$):**

| Kriteria | C1 ($a_{i1}/1.53$) | C2 ($a_{i2}/4.50$) | C3 ($a_{i3}/8.00$) | Jumlah Baris | Bobot Prioritas ($W_i = \text{Jumlah}/3$) |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **C1** | 0.652 | 0.667 | 0.625 | 1.944 | **0.648** |
| **C2** | 0.217 | 0.222 | 0.250 | 0.690 | **0.230** |
| **C3** | 0.130 | 0.111 | 0.125 | 0.367 | **0.122** |

**3. Uji Konsistensi:**
- $B_1 = (1 \times 0.648) + (3 \times 0.230) + (5 \times 0.122) = 1.948 \implies \lambda_1 = 1.948 / 0.648 = 3.006$
- $B_2 = (0.333 \times 0.648) + (1 \times 0.230) + (2 \times 0.122) = 0.690 \implies \lambda_2 = 0.690 / 0.230 = 3.000$
- $B_3 = (0.200 \times 0.648) + (0.5 \times 0.230) + (1 \times 0.122) = 0.367 \implies \lambda_3 = 0.367 / 0.122 = 3.008$
- $\lambda_{\max} = (3.006 + 3.000 + 3.008) / 3 = 3.005$
- $CI = (3.005 - 3) / (3 - 1) = 0.0025$
- $RC$ untuk $n = 3$ adalah $0.58$, maka $CR = 0.0025 / 0.58 = \mathbf{0.004} \le 0.1$ (**KONSISTEN / VALID**).

### B. Tahap SAW (Normalisasi & Ranking Siswa)
Misalkan nilai rapor mentah ($X_{ij}$):

| Siswa | C1 (Mat) | C2 (IPA) | C3 (Ing) |
| :--- | :---: | :---: | :---: |
| **Andi** | 90 | 80 | 85 |
| **Budi** | 80 | 95 | 90 |
| **Pembagi $\max(X_{ij})$** | **90** | **95** | **90** |

**1. Normalisasi ($R_{ij} = X_{ij} / \max$):**
- **Andi**: $R_{11} = 90/90 = 1.000$, $R_{12} = 80/95 = 0.842$, $R_{13} = 85/90 = 0.944$
- **Budi**: $R_{21} = 80/90 = 0.889$, $R_{22} = 95/95 = 1.000$, $R_{23} = 90/90 = 1.000$

**2. Skor Akhir ($V_i = \sum W_j \times R_{ij}$):**
- **Andi**: $(0.648 \times 1.000) + (0.230 \times 0.842) + (0.122 \times 0.944) = 0.648 + 0.194 + 0.115 = \mathbf{0.957}$ → **Rank 1**
- **Budi**: $(0.648 \times 0.889) + (0.230 \times 1.000) + (0.122 \times 1.000) = 0.576 + 0.230 + 0.122 = \mathbf{0.928}$ → **Rank 2**

*(Meskipun rata-rata biasa Budi lebih tinggi, Andi menjadi Rank 1 karena bobot Matematika dari AHP paling dominan).*

---

## 7. Catatan Teknis & Batasan pada Implementasi Kode

Beberapa hal penting yang perlu diperhatikan saat menggunakan atau mendemokan aplikasi ini:

1. **Jangan menginput nilai alternatif `0`**: Pada [`RankingController.php`](../app/Http/Controllers/Admin/RankingController.php) baris 72–76, terdapat kondisi `if ($val == 0) { $dividers = 0; }` yang akan menimpa array `$dividers` dan menyebabkan error pada baris berikutnya. Pastikan seluruh nilai alternatif siswa $> 0$.
2. **Minimal pilih 2 kriteria (disarankan $\ge 3$)** saat membuat perbandingan AHP: Untuk $n = 1$, rumus $CI = (\lambda_{\max} - n)/(n - 1)$ akan menghasilkan pembagian dengan nol. Untuk $n = 2$, nilai $RC = 0$ sehingga $CR$ selalu dianggap `0`.
3. **Syarat Tombol Ranking Aktif (`checkIfAbleToRank`)**: Semua kriteria yang terdaftar di tabel `criterias` wajib memiliki minimal satu data nilai di tabel `alternatives`, jika tidak maka sistem menampilkan pesan bahwa operator belum menginputkan alternatif.
4. **Presisi Desimal**: Di beberapa titik perhitungan (`CriteriaPerbandinganController.php` dan `RankingController.php`), kode menggunakan pemotongan string `substr(..., 0, 11)` sebelum dijumlahkan, dan tampilan tabel dibulatkan menggunakan `round(..., 2)` hingga `round(..., 4)` untuk kerapian tampilan.
