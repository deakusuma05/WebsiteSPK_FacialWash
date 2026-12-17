# DOKUMEN ACUAN LAPORAN SPK CLOUDIE GLOW

## Sistem Pendukung Keputusan Pemilihan Facial Wash dengan AHP dan SAW

Dokumen ini merupakan kerangka laporan Kelompok 9 yang mengikuti dataset dan implementasi aktual Cloudie Glow. Isilah identitas kelompok, sumber lapangan, tanggal pengambilan data, dan sitasi sesuai dokumen yang benar-benar tersedia.

> **Catatan akademik:** baseline memiliki lima kriteria dan 30 alternatif. N2 revisi dan AIJ pada baseline diperlakukan sebagai **simulasi akademik** karena bukti konfirmasi ulang N2 tidak dicantumkan dalam repository. Dokumen ini tidak mencantumkan atau mengklaim konfirmasi WhatsApp.

---

# BAB I PENDAHULUAN

## 1.1 Latar Belakang

Pemilihan facial wash merupakan masalah pengambilan keputusan multikriteria. Pengguna perlu mempertimbangkan kesesuaian jenis kulit, harga, kandungan bahan aktif, pengenalan merek, dan tekstur. Banyaknya alternatif dan perbedaan prioritas pengguna membuat proses manual sulit dibandingkan secara konsisten.

Sistem Pendukung Keputusan dapat membantu mengubah pertimbangan tersebut menjadi proses terstruktur. AHP digunakan untuk menentukan bobot kepentingan kriteria melalui perbandingan berpasangan dan menguji konsistensinya. SAW digunakan untuk menormalisasi nilai alternatif dan menghasilkan ranking berdasarkan bobot AHP.

Cloudie Glow mengimplementasikan kombinasi tersebut dalam aplikasi web dengan portal publik, konsultasi personal, transparansi perhitungan, dan panel admin.

## 1.2 Rumusan Masalah

1. Bagaimana menentukan bobot lima kriteria secara terstruktur?
2. Bagaimana menguji konsistensi perbandingan kriteria?
3. Bagaimana menghitung ranking 30 alternatif menggunakan SAW?
4. Bagaimana menyediakan transparansi matriks, normalisasi, kontribusi, dan hasil?
5. Bagaimana membedakan hasil resmi, personal, dan simulasi akademik?

## 1.3 Batasan Masalah

1. Dataset baseline terdiri atas 30 alternatif, 29 brand, lima kriteria, dan 150 evaluasi produk-kriteria.
2. Produk dan nilai evaluasi dikelola administrator; pengguna tidak menambah alternatif secara langsung.
3. AHP digunakan untuk bobot kriteria, bukan diagnosis medis.
4. SAW menghasilkan ranking relatif berdasarkan dataset dan rubrik.
5. N2 revisi dan AIJ ditulis sebagai simulasi akademik sampai bukti yang sah tersedia.
6. Harga hanya disebut aktual jika data per 100 ml terverifikasi; skor C2 tanpa harga aktual disebut kategori perkiraan.

## 1.4 Tujuan dan Manfaat

Tujuannya adalah membangun SPK berbasis web untuk menghitung bobot kriteria dengan AHP, meranking alternatif dengan SAW, menyediakan transparansi perhitungan, serta mendukung konsultasi personal. Manfaatnya adalah membantu pengguna membandingkan produk secara terstruktur dan menjadi implementasi materi SPK yang dapat diuji.

## 1.5 Sistematika Penulisan

BAB I pendahuluan; BAB II landasan teori; BAB III metodologi dan perancangan; BAB IV implementasi, hasil, dan pembahasan; BAB V kesimpulan dan saran; lampiran berisi data, matriks, screenshot, dan bukti pengujian.

---

# BAB II LANDASAN TEORI

## 2.1 Sistem Pendukung Keputusan

SPK membantu keputusan semiterstruktur dengan menggabungkan data, model, dan antarmuka. Dalam Cloudie Glow, data management menyimpan produk, kriteria, rubrik, evaluasi, sumber, dan versi dataset. Model management menjalankan AHP, AIJ, SAW, ranking, filter, dan sensitivitas.

## 2.2 Pengambilan Keputusan Multikriteria

Setiap alternatif memiliki nilai pada sejumlah kriteria. Kriteria benefit semakin besar semakin baik, sedangkan cost semakin kecil semakin baik. Bobot menunjukkan tingkat kepentingan kriteria.

## 2.3 Analytical Hierarchy Process

AHP menggunakan matriks perbandingan berpasangan. Skala Saaty yang digunakan adalah 1 sampai 9:

| Nilai | Makna |
|---:|---|
| 1 | Sama penting |
| 2–3 | Sedikit lebih penting |
| 4–5 | Lebih penting |
| 6–7 | Sangat lebih penting |
| 8–9 | Mendekati atau mutlak lebih penting |

Matriks reciprocal dibentuk sebagai berikut:

aij = nilai perbandingan; aji = 1/aij; aii = 1.

Jumlah kolom:

Sj = sum(aij).

Normalisasi:

Nij = aij / Sj.

Bobot prioritas dengan rata-rata baris:

Wi = sum(Nij) / n.

Weighted sum vector dan consistency vector:

WSVi = sum(aij × Wj), sedangkan CVi = WSVi / Wi.

Lambda maksimum, CI, dan CR:

lambda_max = sum(CVi) / n

CI = (lambda_max − n) / (n − 1)

CR = CI / RI

Untuk lima kriteria, RI = 1,12. Penilaian dianggap konsisten jika CR kurang dari atau sama dengan 0,10. Jika CR lebih besar dari 0,10, sistem memblokir SAW personal dan menyarankan pasangan yang perlu ditinjau.

## 2.4 Geometric Mean dan AIJ

Penggabungan dua matriks dilakukan pada elemen perbandingan:

aij,group = sqrt(aij,N1 × aij,N2).

Matriks gabungan dihitung ulang dengan seluruh tahapan AHP. CR gabungan tidak dihitung dengan merata-ratakan CR responden. Status konfirmasi, simulasi, dan publikasi harus dipisahkan dari konsistensi matematis.

## 2.5 Simple Additive Weighting

Untuk kriteria benefit:

rij = xij / max(xj).

Untuk kriteria cost:

rij = min(xj) / xij.

Kontribusi dan nilai akhir:

cij = Wj × rij

Vi = sum(Wj × rij).

Alternatif diurutkan dari Vi terbesar ke terkecil. Skor yang sama memperoleh competition ranking, misalnya 1, 2, 2, 4.

## 2.6 Kriteria Cloudie Glow

| Kode | Kriteria | Atribut | Skala |
|---|---|---|---|
| C1 | Sasaran jenis kulit | Benefit | 1–4 |
| C2 | Harga per 100 ml | Cost | 1–5 |
| C3 | Kandungan bahan aktif | Benefit | 1–4 |
| C4 | Pengenalan brand | Benefit | 1–4 |
| C5 | Tekstur | Benefit | 1–4 |

Rubrik detail tiap skala harus disalin dari data master atau workbook final kelompok, bukan dibuat berdasarkan perkiraan.

---

# BAB III METODOLOGI DAN PERANCANGAN SISTEM

## 3.1 Tahapan Penelitian

1. Identifikasi masalah.
2. Studi literatur SPK, AHP, SAW, dan ranking.
3. Pemeriksaan workbook dan dokumentasi referensi.
4. Penetapan alternatif, kriteria, atribut, dan rubrik.
5. Perancangan database dan alur pengguna.
6. Implementasi AHP, AIJ, SAW, ranking, filter, dan transparansi.
7. Validasi terhadap workbook serta perhitungan independen.
8. Pengujian fungsional, integrasi, browser, keamanan dasar, dan responsivitas.
9. Analisis hasil dan penyusunan kesimpulan.

## 3.2 Sumber Data

Tuliskan workbook, dokumentasi referensi, sumber kriteria, data produk, sumber harga, rubrik, dan tanggal pengambilan data yang benar-benar digunakan. Untuk setiap sumber, cantumkan jenis informasi, tanggal akses, dan cara verifikasi. Narasumber ditulis sebagai N1 dan N2 tanpa identitas pribadi.

## 3.3 Arsitektur

- Presentation: Blade, Alpine.js, JavaScript, dan CSS.
- HTTP: route dan controller.
- Business logic: AhpService, AhpAggregationService, SawService, RankingService, PublicationWorkflowService, dan ImportExportService.
- Persistence: Eloquent model, migration, database, dan dataset version.
- Quality: unit test, feature test, browser QA, dan verifikasi matematika.

## 3.4 Alur AHP–SAW

1. Admin menyediakan alternatif dan evaluasi.
2. Pengguna atau responden mengisi perbandingan berpasangan.
3. Sistem membentuk matriks reciprocal.
4. Sistem menghitung bobot dan CR.
5. CR tidak konsisten memblokir SAW.
6. CR konsisten mengaktifkan SAW.
7. Sistem menentukan cakupan alternatif.
8. Sistem menghitung pembagi benefit/cost dinamis.
9. Sistem menghitung normalisasi, kontribusi, preferensi, dan ranking.
10. Sistem menyimpan snapshot serta menampilkan detail.

## 3.5 Rancangan Pengujian

| Jenis | Tujuan |
|---|---|
| Unit | Rumus AHP, SAW, validasi, dan tie ranking |
| Feature | Alur HTTP, database, filter, wizard, dan authorization |
| Integration | Perbandingan workbook, JSON, service, snapshot, dan UI |
| Browser | Alur pengguna, console error, gambar, overflow, dan viewport |
| Security dasar | Middleware admin, CSRF, upload, import, dan secret hygiene |

---

# BAB IV IMPLEMENTASI, HASIL, DAN PEMBAHASAN

## 4.1 Implementasi

Jelaskan home, katalog, detail produk, compare, Find My Match, wizard kebutuhan, wizard AHP, hasil personal, halaman detail perhitungan, dan panel admin. Setiap screenshot diberi nomor gambar, caption, dan penjelasan fungsi.

## 4.2 Hasil Perhitungan AHP

Tampilkan contoh matriks, jumlah kolom, normalisasi, bobot, WSV, CV, lambda_max, CI, RI, dan CR. Hasil baseline yang telah diverifikasi:

| Skenario | CR | Keterangan |
|---|---:|---|
| N1 | 0,0152507193 | Konsisten |
| N2 revisi | 0,0717866651 | Konsisten secara matematis; simulasi akademik |
| AIJ | 0,0319791516 | Konsisten secara matematis; simulasi akademik |

Konsistensi matematis tidak sama dengan bukti keabsahan wawancara. Kedua hal tersebut harus ditulis terpisah.

## 4.3 Hasil Perhitungan SAW

Tampilkan matriks keputusan 30 × 5, pembagi normalisasi, contoh normalisasi, kontribusi, nilai preferensi, dan ranking. Ambil angka dari snapshot atau workbook aktual. Jangan mengisi tabel dengan angka perkiraan.

Format analisis satu alternatif:

| Kriteria | Nilai mentah | Normalisasi | Bobot | Kontribusi |
|---|---:|---:|---:|---:|
| C1 | dari snapshot | hitung | W1 | W1 × R1 |
| C2 | dari snapshot | cost | W2 | W2 × R2 |
| C3 | dari snapshot | hitung | W3 | W3 × R3 |
| C4 | dari snapshot | hitung | W4 | W4 × R4 |
| C5 | dari snapshot | hitung | W5 | W5 × R5 |
| Total |  |  |  | Vi |

## 4.4 Analisis Alternatif

Analisis alternatif terbaik berdasarkan Vi terbesar dan alternatif terendah berdasarkan Vi terkecil. Jelaskan kontribusi dominan, bukan hanya nama produk. Hindari klaim bahwa ranking berarti produk pasti paling efektif secara klinis.

## 4.5 Analisis Kontribusi

Gunakan contribution matrix untuk menjelaskan pengaruh setiap kriteria terhadap Vi. Total kontribusi satu alternatif sama dengan nilai preferensinya. Sajikan top 3 dan alternatif terendah dalam tabel atau diagram.

## 4.6 Analisis Sensitivitas

Analisis sensitivitas mengubah satu bobot target dan menjaga total bobot tetap 1. Untuk target baru Wk':

Wk' = bobot target baru.

Wj' = Wj × (1 − Wk') / (1 − Wk), untuk kriteria lain.

Hitung ulang SAW untuk seluruh alternatif, lalu bandingkan ranking lama dan baru. Simulasi tidak boleh menimpa bobot AHP resmi. Cantumkan alternatif yang naik, turun, atau tetap.

## 4.7 Pembahasan

Bahas hubungan bobot AHP dan ranking SAW, pengaruh cost C2, perbedaan mode seluruh produk dan subset, pengaruh filter, ranking seri, perubahan dataset, serta keterbatasan data.

## 4.8 Pengujian

Cantumkan jumlah test lulus, assertions, database pengujian, build, Composer audit, npm audit, browser QA, viewport, error console, broken image, serta validasi workbook. Status PASS hanya boleh digunakan apabila ada bukti pengujian.

---

# BAB V KESIMPULAN DAN SARAN

## 5.1 Kesimpulan

1. AHP menghasilkan bobot prioritas dan CR berdasarkan perbandingan berpasangan.
2. SAW menggunakan bobot AHP untuk menghasilkan nilai preferensi dan ranking 30 alternatif.
3. Sistem menyediakan transparansi matriks, normalisasi, kontribusi, skor, dan ranking.
4. N1, N2 revisi, dan AIJ konsisten secara matematis pada baseline, tetapi N2 revisi dan AIJ tetap simulasi akademik tanpa bukti konfirmasi ulang.
5. Sistem menghasilkan ranking relatif, bukan diagnosis atau klaim klinis.

## 5.2 Saran

1. Tambahkan sumber dan tanggal setiap pembaruan dataset.
2. Pisahkan ConsumerWizardController menjadi beberapa action/use-case bila sistem dikembangkan lebih besar.
3. Tambahkan hostile import test dan login rate limiting sebelum deployment publik.
4. Lakukan staging test dengan konfigurasi production.
5. Publikasikan AIJ sebagai rekomendasi umum hanya setelah proses verifikasi dan persetujuan selesai.

---

# LAMPIRAN

1. Workbook dan hash file sumber.
2. Lima kriteria dan rubrik skala.
3. Daftar 30 alternatif dan 29 brand.
4. Matriks AHP N1.
5. Matriks AHP N2 raw dan revisi.
6. Matriks geometric mean AIJ.
7. Bobot, lambda_max, CI, RI, dan CR.
8. Matriks keputusan 30 × 5.
9. Pembagi dan normalisasi SAW.
10. Kontribusi dan ranking 90 skor.
11. Analisis terbaik/terendah.
12. Analisis sensitivitas.
13. Screenshot alur aplikasi.
14. Bukti pengujian.
15. Pernyataan keterbatasan dan status simulasi akademik.

## Checklist sebelum dikumpulkan

- [ ] Identitas kelompok, dosen, dan format kampus sudah diisi.
- [ ] Semua angka diambil dari workbook atau snapshot aktual.
- [ ] N2 dan AIJ ditulis sebagai simulasi akademik.
- [ ] Tidak ada identitas atau percakapan pribadi narasumber.
- [ ] Rumus AHP dan SAW sama dengan implementasi.
- [ ] Jumlah bobot setiap skenario sama dengan 1.
- [ ] CR, ranking terbaik/terendah, kontribusi, dan sensitivitas dianalisis.
- [ ] Screenshot memiliki nomor dan caption.
- [ ] Referensi dan sitasi sesuai format kampus.
