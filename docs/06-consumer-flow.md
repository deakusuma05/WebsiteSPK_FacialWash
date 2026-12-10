# 06 — Alur Konsumen & Wizard Rekomendasi Personal (`Find My Match`)

Dokumen ini menjelaskan arsitektur, alur interaksi, isolasi sesi tanpa login, mekanisme filter dua mode, serta aturan validasi matematis pada fitur konsultasi konsumen **Cloudie Glow** (*Find My Match*).

---

## 1. Prinsip Desain Alur Konsumen

1. **Akses Publik Tanpa Login**: Konsumen dapat menjelajahi katalog 30 produk, 29 merek, perbandingan produk, rekomendasi umum, maupun menjalankan wizard rekomendasi personal tanpa perlu membuat akun.
2. **Isolasi Sesi Berbasis Token & Kepemilikan Peramban**:
   - Setiap konsultasi baru menghasilkan `session_token` acak kriptografis sepanjang 48 karakter pada tabel `consumer_sessions` (berlaku 7 hari).
   - Token yang dibuat didaftarkan ke dalam array sesi HTTP peramban (`owned_consumer_tokens`).
   - `ConsumerWizardController::resolveOwnedSession()` memverifikasi kepemilikan token tersebut pada setiap request `GET` maupun `POST`. Jika pengguna lain mencoba mengakses URL `/find-my-match/{token}/*` yang bukan milik sesi perambannya, sistem langsung menolak dengan **`403 Forbidden`**.
3. **Pemisahan Bobot Personal vs Bobot Resmi**:
   - Sesi AHP personal disimpan dengan `session_type = 'consumer_personal'` (`AHP-PERSONAL-{id}`) dan `is_published = false`.
   - Sesi SAW personal disimpan dengan `session_type = 'consumer_personal'` (`SAW-PERSONAL-{id}`) dan `is_published = false`.
   - Bobot personal konsumen **tidak pernah** digabungkan ke dalam Geometric Mean narasumber resmi (`N1` & `N2`) dan **tidak pernah** menduplikasi atau mengubah 30 master produk maupun 150 skor matriks keputusan bersama.

---

## 2. Tahapan Wizard `Find My Match`

```
[GET /find-my-match]
   │  Pengantar ruang lingkup kulit berminyak + preview 5 kriteria
   ▼
[POST /find-my-match/start]
   │  Membuat ConsumerSession + ConsumerPreference default
   ▼
[Tahap 1 — GET/POST /find-my-match/{token}/needs]
   │  1. Kondisi kulit (oily, combination_oily, other, unknown) + catatan cakupan non-medis
   │  2. Preferensi anggaran per 100 ml (opsional, transparan terhadap ketersediaan harga aktual)
   │  3. Filter merek favorit (opsional, tidak menambah skor C4)
   │  4. Mode cakupan SAW: Ranking Seluruh Produk vs Ranking Pilihan Saya
   ▼
[Tahap 2 — GET /find-my-match/{token}/ahp]
   │  10 pertanyaan perbandingan berpasangan (C1..C5) dengan skala Saaty 1–9
   │  - Tombol "Sama Penting" otomatis menetapkan skala 1
   │  - Pilihan Kiri / Kanan otomatis menghitung kebalikan (reciprocal 1/x) di backend
   │  - Mendukung simpan sementara (POST /ahp/draft) & ringkasan 10 jawaban
   ▼
[POST /find-my-match/{token}/calculate]
   ├── Jika CR > 0,10:
   │     Blokir perhitungan SAW, simpan utuh jawaban konsumen (tanpa modifikasi otomatis),
   │     deteksi triad paling tidak konsisten (detectInconsistentTriads), dan arahkan kembali
   │     ke halaman AHP dengan tombol lompat cepat ke nomor pertanyaan yang disarankan.
   └── Jika 0 <= CR <= 0,10:
         Jalankan SawService + RankingService sesuai preferensi filter & mode ranking,
         simpan snapshot perhitungan lengkap, lalu arahkan ke halaman hasil.
   ▼
[Tahap 3 — GET /find-my-match/{token}/results & /calculations]
      - Peringkat #1 spotlight + rincian kontribusi 5 kriteria (Wj × Rij)
      - Podium Top 3 + tautan perbandingan berdampingan (/compare)
      - Profil distribusi bobot AHP personal vs bobot Rekomendasi Umum
      - Penggantian mode ranking & tombol Reset Filter satu klik (POST /filter-mode)
      - Tabel lengkap peringkat personal vs peringkat umum + rincian matriks AHP & SAW
```

---

## 3. Aturan Filter & Dua Mode Perangkingan SAW

| Pengaturan | Perilaku Sistem di `SawService` |
|---|---|
| **`all_products` (Ranking Seluruh Produk)** | Pembagi normalisasi SAW ($\max X_{ij}$ untuk *Benefit*, $\min X_{ij}$ untuk *Cost*) dihitung dari **seluruh 30 produk aktif** pada versi dataset aktif. Filter merek/anggaran hanya menyaring baris yang ditampilkan (`passes_display_filter`) sehingga skor preferensi tetap konsisten secara global. |
| **`filtered_only` (Ranking Pilihan Saya)** | Produk disaring terlebih dahulu berdasarkan filter merek dan harga aktual yang terverifikasi, kemudian pembagi normalisasi SAW ($\max$/$\min$) dihitung ulang secara dinamis khusus dari himpunan produk yang lolos filter. |
| **Filter Merek (`preferred_brand_ids`)** | Hanya bertindak sebagai penyaring kandidat produk; **tidak pernah** mengubah atau mendongkrak skor rubrik *Popularitas Brand* (`C4`). |
| **Filter Anggaran (`budget_max_per_100ml`)** | Mengacu langsung pada kategori rentang harga per 100 ml pada rubrik resmi **C2 (Harga)**: `H1` (< Rp25.000, Skor 1), `H2` (Rp25.000–Rp49.999, Skor 2), `H3` (Rp50.000–Rp74.999, Skor 3), `H4` (Rp75.000–Rp99.999, Skor 4), dan `H5` (≥ Rp100.000, Skor 5). Jika produk memiliki data nominal `price_per_100ml_idr` aktual yang diinput admin, perbandingan juga mempertimbangkan nilai aktual tersebut tanpa pernah mengarang harga fiktif. |
| **Kondisi Hasil Kosong (0 Produk Lolos Filter)** | Sistem menangani himpunan kosong tanpa error pembagian nol, tetap menyimpan bobot AHP personal konsumen, dan menampilkan kartu *empty state* dengan tombol **Reset Filter** satu klik. |

---

## 4. Penanganan Ketidakkonsistenan AHP ($CR > 0{,}10$)

Apabila matriks $5 \times 5$ dari 10 jawaban konsumen menghasilkan $CR > 0{,}10$:
1. Sistem **memblokir** eksekusi `SawService` sehingga tidak ada rekomendasi SAW yang dihasilkan dari bobot tidak konsisten.
2. Jawaban konsumen di `questionnaire_answers` dan `pairwise_comparisons` **tidak diubah secara otomatis**.
3. `AhpService::detectInconsistentTriads()` mengevaluasi seluruh $\binom{5}{3} = 10$ triad $(i, j, k)$ menggunakan rasio diskrepansi antara $a_{ij} \times a_{jk}$ dengan $a_{ik}$, lalu merangking hingga 3 pasangan pertanyaan yang paling berkontribusi terhadap tingginya nilai $CR$.
4. Halaman kuesioner menampilkan nilai $CR$ aktual, tombol pintas menuju pasangan pertanyaan yang disarankan untuk ditinjau ulang, serta tautan alternatif menuju halaman **Rekomendasi Umum**.
