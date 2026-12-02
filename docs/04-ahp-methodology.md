# 04 — Metodologi & Implementasi Mesin AHP + Agregasi AIJ

Dokumen ini menjelaskan implementasi aktual perhitungan **Analytical Hierarchy Process (AHP)** pada [`app/Services/AhpService.php`](../app/Services/AhpService.php) dan penggabungan penilaian narasumber **Aggregation of Individual Judgments (AIJ)** pada [`app/Services/AhpAggregationService.php`](../app/Services/AhpAggregationService.php).

---

## 1. Arsitektur Mesin Tunggal Reusable

Satu mesin `AhpService` digunakan untuk seluruh skenario pembobotan kriteria tanpa duplikasi logika:
1. Sesi wawancara asli Narasumber 1 (`AHP-N1-ORIGINAL`).
2. Arsip wawancara asli Narasumber 2 (`AHP-N2-RAW-ORIGINAL`) dan matriks revisi Narasumber 2 (`AHP-N2-REVISED`).
3. Matriks gabungan narasumber hasil Geometric Mean (`AHP-AIJ-COMBINED-SIM`).
4. Kuesioner rekomendasi personal konsumen (`consumer_personal`).

---

## 2. Tahapan Algoritma `AhpService`

Untuk $n = 5$ kriteria (`C1`–`C5`), jumlah pasangan segitiga atas adalah:

$$
\frac{n(n - 1)}{2} = \frac{5 \times 4}{2} = 10 \text{ pasangan}
$$

### Validasi Matriks Ketat
- Ukuran matriks persegi $n \times n$ ($2 \le n \le 15$).
- Tidak ada elemen `null`, kosong, `NaN`, atau non-positif ($a_{ij} > 0$).
- Diagonal utama wajib bernilai $1$ ($|a_{ii} - 1| \le 10^{-11}$).
- Sifat resiprokal wajib terpenuhi ($|a_{ij} \cdot a_{ji} - 1| \le 10^{-8}$).
- Untuk input kuesioner manusia, skala Saaty wajib bilangan bulat $1$ sampai $9$; jika memilih sama penting (`equal`), skala wajib $1$.

### Rumus Komputasi (Presisi Penuh IEEE 754 `double`)
1. **Penjumlahan Kolom ($S_j$):**
   $$S_j = \sum_{i=1}^{n} a_{ij}$$
2. **Matriks Normalisasi ($N_{ij}$):**
   $$N_{ij} = \frac{a_{ij}}{S_j}$$
3. **Bobot Prioritas Kriteria ($W_i$):**
   $$W_i = \frac{1}{n} \sum_{j=1}^{n} N_{ij}, \quad \text{dengan validasi } \left|\sum_{i=1}^{n} W_i - 1\right| \le 10^{-10}$$
4. **Weighted Sum Vector ($B_i$):**
   $$B_i = (A \times W)_i = \sum_{j=1}^{n} \left(a_{ij} \times W_j\right)$$
5. **Consistency Vector ($\lambda_i$):**
   $$\lambda_i = \frac{B_i}{W_i}$$
6. **Estimasi Eigenvalue Maksimum ($\lambda_{\max}$):**
   $$\lambda_{\max} = \frac{1}{n} \sum_{i=1}^{n} \lambda_i$$
7. **Consistency Index ($CI$):**
   $$CI = \frac{\lambda_{\max} - n}{n - 1}$$
   - **Tanpa `abs()`:** Sistem **tidak pernah** menggunakan `abs()` untuk menyembunyikan $CI$ atau $CR$ negatif yang signifikan.
   - Derau floating-point sangat kecil pada matriks resiprokal konsisten sempurna ($-10^{-11} \le CI < 0$) dinolkan menjadi `0.0`, sedangkan $CI < -10^{-11}$ langsung ditolak dengan `InvalidArgumentException`.
8. **Consistency Ratio ($CR$):**
   $$CR = \frac{CI}{RI}, \quad \text{dengan } RI = 1{,}12 \text{ untuk } n = 5$$
9. **Aturan Konsistensi:**
   - Konsisten apabila $0 \le CR \le 0{,}10$.
   - Sesi dengan $CR > 0{,}10$ ditandai `is_consistent = false` dan **diblokir secara ketat** oleh `assertConsistentForSaw()` agar tidak pernah diteruskan ke perhitungan SAW.

---

## 3. Deteksi Triad Inkonsisten (Tanpa Mengubah Jawaban Otomatis)

Ketika $CR > 0{,}10$, fungsi `detectInconsistentTriads()` memeriksa seluruh kombinasi tiga kriteria $(i < j < k)$ dan membandingkan nilai langsung $a_{ik}$ dengan nilai implikasi transitif $a_{ij} \cdot a_{jk}$:

$$
\tau_{ijk} = \max\!\left(\frac{a_{ij} \cdot a_{jk}}{a_{ik}}, \frac{a_{ik}}{a_{ij} \cdot a_{jk}}\right)
$$

Pasangan pertanyaan dengan akumulasi galat logaritmik $|\ln(a_{ij} a_{jk} / a_{ik})|$ terbesar direkomendasikan kepada pengguna untuk ditinjau ulang **tanpa mengubah jawaban pengguna secara otomatis**.

---

## 4. Agregasi Narasumber (AIJ) pada `AhpAggregationService`

Penggabungan penilaian Narasumber 1 dan Narasumber 2 dilakukan pada elemen matriks perbandingan menggunakan **Geometric Mean**:

$$
a_{ij,\text{group}} = \sqrt{a_{ij,N1} \times a_{ij,N2}}
$$

Ketentuan implementasi yang dijaga ketat:
1. Setiap sesi anggota wajib telah teruji konsisten secara individual ($CR \le 0{,}10$) sebelum digabungkan.
2. Elemen matriks gabungan **tidak dibulatkan** ke bilangan bulat Saaty (disimpan utuh dalam tipe `DOUBLE`).
3. Nilai $CR$ gabungan **tidak dihitung** dari rata-rata $CR$ individual, melainkan dengan menjalankan kembali seluruh tahapan `AhpService` pada matriks gabungan.
4. Hubungan sesi gabungan dan sesi pembentuknya disimpan pada tabel `ahp_session_members`.
5. Apabila salah satu narasumber belum memiliki konfirmasi ulang resmi (seperti `N2` saat ini), sesi gabungan otomatis berstatus `is_simulation = true`, `confirmation_status = pending_member_reconfirmation`, dan `is_published = false`.
