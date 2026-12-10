# 05 — Metodologi & Implementasi Mesin SAW + Competition Ranking

Dokumen ini menjelaskan implementasi aktual perhitungan **Simple Additive Weighting (SAW)** pada [`app/Services/SawService.php`](../app/Services/SawService.php) dan mesin perangkingan serta manajemen snapshot historis pada [`app/Services/RankingService.php`](../app/Services/RankingService.php).

---

## 1. Input & Validasi Ketat (`SawService`)

Setiap eksekusi SAW menggunakan **satu matriks keputusan bersama** (`product_evaluations` terikat pada `dataset_version_id`) dan **bobot prioritas valid** dari sesi AHP (`ahp_session_id`):

1. **Validasi Konsistensi AHP:** `AhpService::assertConsistentForSaw()` memblokir sesi AHP yang belum dihitung atau memiliki $CR > 0{,}10$.
2. **Validasi Kelengkapan Matriks Keputusan:** Seluruh alternatif aktif wajib memiliki skor untuk seluruh kriteria aktif (`0` nilai `null`, `0` duplikasi pasangan produk–kriteria).
3. **Validasi Skala Rubrik & Pembagian Nol:** Setiap skor $X_{ij}$ wajib berada pada rentang skala kriteria (`scale_min`..`scale_max`) dan bernilai positif ketat ($X_{ij} > 0$) sehingga pembagian dengan nol mustahil terjadi.
4. **Validasi Total Bobot:** $\left|\sum_{j=1}^n W_j - 1\right| \le 10^{-8}$.

---

## 2. Pembagi Dinamis, Normalisasi, dan Nilai Preferensi

Pembagi normalisasi $D_j$ selalu dihitung **secara dinamis** berdasarkan alternatif yang masuk dalam cakupan evaluasi (tidak pernah di-hardcode):

$$
D_j = \begin{cases}
\max_i(X_{ij}), & \text{jika kriteria } j \text{ bertipe Benefit} \\
\min_i(X_{ij}), & \text{jika kriteria } j \text{ bertipe Cost}
\end{cases}
$$

Matriks normalisasi $R_{ij}$:

$$
R_{ij} = \begin{cases}
\dfrac{X_{ij}}{D_j}, & \text{untuk kriteria Benefit} \\[8pt]
\dfrac{D_j}{X_{ij}}, & \text{untuk kriteria Cost}
\end{cases}
$$

Kontribusi tiap kriteria $K_{ij}$ dan nilai preferensi akhir $V_i$ (presisi penuh IEEE 754 `double`):

$$
K_{ij} = W_j \times R_{ij}, \qquad V_i = \sum_{j=1}^{n} K_{ij}
$$

### Dua Mode Cakupan Filter Konsumen
- **`all_products` (*Ranking Seluruh Produk*):** Pembagi $D_j$, $R_{ij}$, dan $V_i$ dihitung pada seluruh alternatif aktif; filter brand/anggaran hanya menandai visibilitas tampilan (`passes_display_filter`).
- **`filtered_only` (*Ranking Pilihan Saya*):** Alternatif difilter terlebih dahulu sebelum menghitung ulang $D_j$, $R_{ij}$, $V_i$, dan urutan peringkat pada subset yang lolos filter.

---

## 3. Competition Ranking & Penanganan Seri (`RankingService`)

1. Alternatif diurutkan menurun berdasarkan $V_i$.
2. Jika $|V_a - V_b| \le 10^{-11}$ (`TIE_TOLERANCE`), kedua alternatif diperlakukan **identik (seri)** dan mendapatkan **peringkat yang sama** (*competition ranking*: `1, 2, 2, 4`).
3. Pengurutan sekunder menggunakan nomor urut kode alternatif secara numerik (`A2` sebelum `A30`, `A5` sebelum `A19`) **tanpa mengubah nomor peringkat seri**.
4. Setiap produk dilengkapi identifikasi **kriteria paling dominan** ($\arg\max_j K_{ij}$) dan ringkasan penjelasan non-medis yang mudah dipahami konsumen.

---

## 4. Tiga Skenario Baseline & Immutability Snapshot

`BaselineSawCalculationSeeder` menghitung secara dinamis 3 sesi SAW (total **90 skor preferensi** dan **450 sel normalisasi/kontribusi**):
1. `SAW-N1-BASELINE` — Menggunakan bobot `AHP-N1-ORIGINAL` (benchmark akademik terkonfirmasi).
2. `SAW-N2-BASELINE` — Menggunakan bobot `AHP-N2-REVISED` (mode simulasi menunggu konfirmasi ulang N2).
3. `SAW-AIJ-COMBINED-SIM` — Menggunakan bobot gabungan `AHP-AIJ-COMBINED-SIM` (mode simulasi, belum dipublikasikan resmi).

### Perlindungan Riwayat Perhitungan (Snapshot Immutability)
- Setiap `SawSession` menyimpan JSON lengkap `calculation_snapshot` (berisi metadata versi dataset, sesi AHP, bobot, pembagi, matriks keputusan, matriks normalisasi, matriks kontribusi, dan tabel ranking).
- Tabel `saw_details` dan `ranking_results` menyimpan kolom snapshot (`product_code_snapshot`, `product_name_snapshot`, `brand_name_snapshot`) serta relasi `product_id` bersifat `ON DELETE SET NULL`.
- Ketika master produk atau nilai `product_evaluations` berubah, ditambah, atau dihapus, sesi SAW lama otomatis ditandai `needs_recalculation = true`, sementara seluruh data historis dan snapshot ranking lama tetap **100% utuh dan tidak rusak**.
