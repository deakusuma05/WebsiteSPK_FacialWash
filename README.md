# Cloudie Glow — SPK Pemilihan Facial Wash

Cloudie Glow adalah aplikasi Sistem Pendukung Keputusan (SPK) untuk membantu memilih facial wash menggunakan AHP untuk menentukan bobot prioritas dan SAW untuk menghitung skor serta ranking alternatif.

## Fitur

- Katalog, detail produk, perbandingan, FAQ, dan transparansi perhitungan.
- Wizard konsultasi anonim: preferensi kulit, filter merek/anggaran, 10 perbandingan AHP, simpan draft, validasi CR, rekomendasi personal, dan detail perhitungan.
- Panel admin untuk mengelola produk, kriteria, evaluasi, sumber data, dataset, perhitungan, analisis, dan publikasi.

> **Catatan akademik:** dataset baseline memuat 5 kriteria dan 30 alternatif. Matriks revisi N2 dan AIJ diperlakukan sebagai **simulasi akademik** karena bukti konfirmasi ulang N2 tidak dicantumkan dalam repository. Jangan menyebut AIJ sebagai wawancara aktual atau rekomendasi umum resmi tanpa bukti dan persetujuan yang sah.

## Struktur proyek

- app/Http/Controllers — menerima request dan mengatur alur HTTP.
- app/Services — logika bisnis AHP, SAW, ranking, import/export, dan publikasi.
- app/Models — model dan relasi database.
- resources/views — Blade UI publik dan admin.
- resources/js dan resources/css — asset frontend.
- database/migrations dan database/seeders — struktur serta baseline database.
- routes — definisi endpoint.
- tests — unit, feature, dan integration tests.
- docs, reference, dan data — dokumentasi, workbook, serta dataset terverifikasi.

## Persyaratan

PHP 8.2+, Composer, MySQL 8+, Node.js/npm, serta ekstensi PHP pdo_mysql, mbstring, zip, dan gd.

## Instalasi Windows

```powershell
git clone https://github.com/deakusuma05/WebsiteSPK_FacialWash.git
Set-Location WebsiteSPK_FacialWash
git switch feature/cloudie-glow-spk-ahp-saw
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Buat database lokal baru, lalu isi DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD, ADMIN_DEFAULT_EMAIL, dan ADMIN_DEFAULT_PASSWORD di .env. Jangan commit .env atau kredensial.

```powershell
php artisan migrate
php artisan db:seed
npm ci
npm run build
php artisan serve
```

Buka http://127.0.0.1:8000. Untuk pengembangan frontend, gunakan npm run dev. Jangan menjalankan migrate:fresh pada database penting.

## Metode AHP dan SAW

1. AHP membentuk matriks resiprokal, menormalisasi kolom, menghitung rata-rata baris sebagai bobot, lalu menghitung lambda max, CI, RI, dan CR. SAW personal diblokir jika CR lebih dari 0,10.
2. AIJ menggunakan geometric mean untuk menggabungkan perbandingan N1 dan N2. Baseline N2 revisi dan AIJ adalah simulasi akademik.
3. SAW menggunakan normalisasi benefit dan cost, lalu menjumlahkan kontribusi bobot dikali nilai normalisasi.
4. Ranking memakai competition ranking; alternatif dengan skor seri memperoleh ranking yang sama.

Implementasi utama berada di app/Services/AhpService.php, app/Services/AhpAggregationService.php, app/Services/SawService.php, dan app/Services/RankingService.php. Penjelasan rinci tersedia di docs/04-ahp-methodology.md, docs/05-saw-methodology.md, dan docs/08-calculation-validation.md.

## Pengujian

Gunakan database pengujian terpisah:

```powershell
$env:DB_CONNECTION = "mysql"
$env:DB_DATABASE = "cloudie_glow_spk_test"
php artisan test
composer audit
npm audit
npm run build
php tools/verify-math.php
```

GitHub Actions pada .github/workflows/ci.yml menjalankan test Laravel dengan MySQL, audit dependency, dan build frontend. QA browser tersedia di tools/browser-qa.mjs. Bukti audit ada di docs/evidence/.

## Deployment

Deployment belum dilakukan. Sebelum production, gunakan environment production terpisah dengan APP_DEBUG=false, APP_KEY dan kredensial unik, TLS, backup MySQL, migration terencana, dan smoke test staging. Jangan menjalankan seeder baseline pada database production yang sudah berisi data. Pastikan status simulasi akademik N2 dan AIJ tetap terlihat dan tidak dipublikasikan sebagai wawancara aktual.

## Keterbatasan

Hasil merupakan ranking relatif berdasarkan dataset dan rubrik, bukan diagnosis klinis. Harga aktual hanya ditampilkan jika tersedia dan terverifikasi per 100 ml; skor C2 tanpa harga aktual ditampilkan sebagai kategori perkiraan. Data produk, sumber, klaim, tanggal, dan lisensi gambar perlu diverifikasi kembali setiap kali dataset diperbarui.
