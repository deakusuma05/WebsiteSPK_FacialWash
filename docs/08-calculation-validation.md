# 08 — Laporan Validasi Perhitungan Matematis AHP–SAW & Audit Excel

> **Phase 1 Independent Verification Report**
> **Sumber Benchmark:** `reference/Kelompok 9-Final Project SPK (2).xlsx` & Section P Master Instruction
> **Toleransi Maksimal:** `1e-8` (presisi komputasi penuh IEEE 754 double, tanpa pemotongan/pembulatan antara)

## 1. Ringkasan Hasil Validasi

- **Total Pemeriksaan Otomatis:** `69 passed`, `0 failed`, `0 skipped`.
- **Selisih Maksimal Bobot AHP vs Excel:** `N1 = 4.47e-11`, `N2 = 2.97e-11` (jauh di bawah batas `1e-8`).
- **Selisih CR vs Excel:** `N1 = 3.52e-12`, `N2 = 2.42e-12`.
- **Selisih Maksimal Normalisasi SAW (150 sel) vs Excel:** `N1 = 3.33e-11`, `N2 = 3.33e-11`.
- **Selisih Maksimal Skor Preferensi SAW (30 produk) vs Excel:** `N1 = 3.85e-11`, `N2 = 4.89e-11`.
- **Kesesuaian Peringkat (30 produk, competition ranking):** **100% identik** pada N1 dan N2.

## 2. Validasi Bobot AHP & Uji Konsistensi ($RI = 1{,}12$ untuk $n = 5$)

| Metrik | N1 (Wawancara Asli) | N2 (Wawancara Asli — Raw) | N2 (Revisi — Pending Konfirmasi) | Gabungan AIJ (Simulasi) |
|---|---:|---:|---:|---:|
| C1 — Sasaran jenis kulit | 0.0985727729 | 0.0688185666 | 0.1183173309 | 0.1073210083 |
| C2 — Harga per 100 ml | 0.2617879881 | 0.2774709015 | 0.2427305979 | 0.2541419932 |
| C3 — Kandungan bahan aktif | 0.1610504070 | 0.3377938144 | 0.2044354744 | 0.1807749094 |
| C4 — Pengenalan brand | 0.4162124455 | 0.2979634088 | 0.3729761858 | 0.3952666812 |
| C5 — Tekstur produk | 0.0623763866 | 0.0179533087 | 0.0615404110 | 0.0624954079 |
| **Total Bobot** | 1.0000000000 | 1.0000000000 | 1.0000000000 | 1.0000000000 |
| $\lambda_{\max}$ | 5.0683232224 | 8.2864731623 | 5.3216042597 | 5.1432665994 |
| $CI$ | 0.0170808056 | 0.8216182906 | 0.0804010649 | 0.0358166498 |
| **$CR$** | **0.0152507193** | **0.7335877594** | **0.0717866651** | **0.0319791516** |
| **Konsisten ($CR \le 0{,}10$)** | Ya | **Tidak** (kontradiksi triad) | Ya (matematis saja) | Ya (simulasi) |
| **Status Sumber** | Terkonfirmasi | Wawancara mentah (dipertahankan terpisah) | **Belum ada bukti konfirmasi ulang** | **Simulasi / belum dipublikasikan** |

> **Temuan Penting Validitas N2:** Wawancara asli N2 pada sheet `Matriks perbandingan` menghasilkan $CR = 0{,}7335877594$ (tidak konsisten karena kontradiksi triad seperti `C2 > C3 (4)`, `C3 > C4 (8)`, namun `C4 > C2 (7)`). Matriks revisi N2 pada sheet `AHP narsum 2` telah konsisten secara matematis ($CR = 0{,}0717866651$), tetapi konsistensi matematis **tidak** otomatis menggantikan validitas konfirmasi ulang narasumber. Keduanya disimpan terpisah dalam sistem.

## 3. Pembagi Dinamis SAW (Dataset Baseline 30 Produk)

| Kriteria | Atribut | Pembagi Dinamis Aktual | Keterangan |
|---|---|---:|---|
| `C1` | Benefit | `4` ($\max X_{i1}$) | Dihitung dinamis dari 30 alternatif aktif |
| `C2` | Cost | `2` ($\min X_{i2}$) | Belum ada produk berskor 1 pada 30 alternatif saat ini |
| `C3` | Benefit | `4` ($\max X_{i3}$) | Dihitung dinamis |
| `C4` | Benefit | `4` ($\max X_{i4}$) | Dihitung dinamis |
| `C5` | Benefit | `4` ($\max X_{i5}$) | Dihitung dinamis |

## 4. Hasil Lengkap Perangkingan 30 Alternatif (N1, N2, dan Gabungan AIJ)

Aturan seri menggunakan **competition ranking** (`1, 2, 2, 4`) dengan toleransi numerik dan pengurutan sekunder berdasarkan nomor kode alternatif (`A1`..`A30`).

| Rank AIJ | Kode | Nama Produk | Skor AIJ (Simulasi) | Rank N1 | Skor N1 | Rank N2 | Skor N2 |
|---:|---|---|---:|---:|---:|---:|---:|
| 1 | `A27` | Garnier Pure Active Anti-Acne White Foam | 0.9843761480 | 1 | 0.9844059034 | 1 | 0.9846148973 |
| 2 | `A6` | Wardah Perfect Bright Creamy Foam Brightening Oil Control | 0.9731697479 | 2 | 0.9753568068 | 2 | 0.9704206673 |
| 3 | `A20` | Kahf Triple Action Oil and Comedo Defense Face Wash | 0.9687522961 | 3 | 0.9688118067 | 3 | 0.9692297945 |
| 4 | `A7` | Clean & Clear Daily Pore Cleanser | 0.9011833297 | 4 | 0.8959468886 | 4 | 0.9067559535 |
| 5 | `A2` | Emina Bright Stuff for Acne Prone Skin Face Wash | 0.8743530776 | 5 | 0.8713036954 | 5 | 0.8771766208 |
| 5 | `A30` | Scora Salicylic Acid Gentle Low pH Cleanser | 0.8743530776 | 5 | 0.8713036954 | 5 | 0.8771766208 |
| 7 | `A8` | Sariayu Acne Care Facial Foam | 0.8587292257 | 7 | 0.8557095988 | 7 | 0.8617915181 |
| 8 | `A22` | Hada Labo Tamagohada Ultimate Mild Peeling Face Wash | 0.8460016461 | 8 | 0.8478568542 | 8 | 0.8445460325 |
| 9 | `A21` | Pigeon Teens Facial Foam Deep Cleansing & Oil Control | 0.7951720230 | 9 | 0.7998275885 | 9 | 0.7891531136 |
| 10 | `A15` | ELFormula Daily Gentle Low pH Facial Cleanser | 0.7741123331 | 11 | 0.7650528946 | 10 | 0.7853906546 |
| 11 | `A29` | Biore Pore & Oil Clear Facial Foam | 0.7640809682 | 10 | 0.7763554354 | 14 | 0.7503780922 |
| 12 | `A14` | Safi White Expert Oil Control & Anti Acne Facial Cleanser | 0.7599125554 | 12 | 0.7516564874 | 11 | 0.7685474716 |
| 13 | `A5` | Cetaphil Oily Skin Cleanser | 0.7486981338 | 13 | 0.7388740958 | 12 | 0.7611175948 |
| 13 | `A19` | La Roche-Posay Effaclar Supramolecular Cleanser | 0.7486981338 | 13 | 0.7388740958 | 12 | 0.7611175948 |
| 15 | `A9` | Senka Perfect Whip Acne Care | 0.7316582291 | 16 | 0.7248156047 | 15 | 0.7404262191 |
| 16 | `A3` | Acnes Creamy Wash | 0.7231480436 | 15 | 0.7349217935 | 17 | 0.7084649123 |
| 17 | `A26` | Innisfree Volcanic Pore BHA Cleansing Foam | 0.7062440297 | 17 | 0.6986368059 | 16 | 0.7161531593 |
| 18 | `A10` | La Roche-Posay Effaclar Foaming Gel Cleanser | 0.6950376296 | 18 | 0.6895877093 | 19 | 0.7019589293 |
| 19 | `A13` | Acnemed Facial Wash for Oily Skin | 0.6879261372 | 19 | 0.6722465693 | 18 | 0.7048827579 |
| 20 | `A4` | COSRX Low pH Good Morning Gel Cleanser | 0.6498439023 | 20 | 0.6493251076 | 20 | 0.6508500607 |
| 21 | `A12` | CeraVe Blemish Control Cleanser | 0.6230512114 | 21 | 0.6101777912 | 21 | 0.6382942156 |
| 22 | `A17` | OXY Perfect Wash | 0.6074353809 | 22 | 0.5983169896 | 23 | 0.6161447597 |
| 23 | `A18` | ERHA Intense Oil Control Facial Wash | 0.6032121394 | 24 | 0.5849839066 | 22 | 0.6239725586 |
| 24 | `A1` | Facerinna Low pH B5 Gel Cleanser | 0.5862947211 | 23 | 0.5971763924 | 26 | 0.5714473031 |
| 25 | `A24` | HNH Skincare Facial Wash Acne Glow | 0.5608551406 | 25 | 0.5413525752 | 24 | 0.5835174589 |
| 26 | `A23` | NMW Acne Cleanser | 0.5510647932 | 26 | 0.5307678730 | 25 | 0.5746295019 |
| 27 | `A25` | Auraderm Facial Wash Oily Skin | 0.5084667768 | 27 | 0.5090237847 | 28 | 0.5080497969 |
| 28 | `A28` | Eucerin DermoPure Pro Acne Cleansing Foam | 0.4974042890 | 29 | 0.4814814866 | 27 | 0.5154708364 |
| 29 | `A11` | Simple Kind To Skin Refreshing Facial Wash | 0.4874780508 | 28 | 0.4931232810 | 29 | 0.4782032567 |
| 30 | `A16` | Bioderma Sébium Gel Moussant | 0.3886533591 | 30 | 0.3853368746 | 30 | 0.3917235634 |

**Kasus Peringkat Seri (Ties) Terverifikasi:**
- **`A2` dan `A30`:** Memiliki vektor skor matriks keputusan identik `[3, 2, 4, 3, 4]` sehingga selalu seri pada **Peringkat 5** di ketiga skenario (peringkat berikutnya langsung **7**, yaitu `A8`).
- **`A5` dan `A19`:** Memiliki vektor skor identik `[4, 5, 4, 3, 4]` sehingga selalu seri (**Peringkat 13** pada N1, **Peringkat 12** pada N2, dan **Peringkat 13** pada Gabungan AIJ).

## 5. Temuan Audit Formula Excel (Tidak Disalin ke Backend)

Audit langsung terhadap XML formula di workbook menemukan **8 sel dengan formula normalisasi Cost `C2` yang keliru** pada sheet `SAW (FIX narsum 1)` dan `SAW (FIX narsum 2)`:

| Sheet | Sel | Alternatif | Formula Aktual di Excel | Masalah & Dampak |
|---|---|---|---|---|
| `SAW (FIX narsum 1)` | `C21` | `A1` | `=MIN('Kriteria per alternatif '!F4/'Kriteria per alternatif '!F4)` | Formula normalisasi cost C2 tidak menggunakan rentang penuh F4:F33 (hanya merujuk sel tunggal F4). Nilai kebetulan benar karena F4=2 adalah nilai minimum saat ini, namun akan salah jika data harga berubah. |
| `SAW (FIX narsum 1)` | `C22` | `A2` | `=MIN('Kriteria per alternatif '!F4/'Kriteria per alternatif '!F5)` | Formula normalisasi cost C2 tidak menggunakan rentang penuh F4:F33 (hanya merujuk sel tunggal F4). Nilai kebetulan benar karena F4=2 adalah nilai minimum saat ini, namun akan salah jika data harga berubah. |
| `SAW (FIX narsum 1)` | `C23` | `A3` | `=MIN('Kriteria per alternatif '!F4)/'Kriteria per alternatif '!F6` | Formula normalisasi cost C2 tidak menggunakan rentang penuh F4:F33 (hanya merujuk sel tunggal F4). Nilai kebetulan benar karena F4=2 adalah nilai minimum saat ini, namun akan salah jika data harga berubah. |
| `SAW (FIX narsum 1)` | `C24` | `A4` | `=MIN('Kriteria per alternatif '!F4)/'Kriteria per alternatif '!F7` | Formula normalisasi cost C2 tidak menggunakan rentang penuh F4:F33 (hanya merujuk sel tunggal F4). Nilai kebetulan benar karena F4=2 adalah nilai minimum saat ini, namun akan salah jika data harga berubah. |
| `SAW (FIX narsum 2)` | `C21` | `A1` | `=MIN('Kriteria per alternatif '!F4/'Kriteria per alternatif '!F4)` | Formula normalisasi cost C2 tidak menggunakan rentang penuh F4:F33 (hanya merujuk sel tunggal F4). Nilai kebetulan benar karena F4=2 adalah nilai minimum saat ini, namun akan salah jika data harga berubah. |
| `SAW (FIX narsum 2)` | `C22` | `A2` | `=MIN('Kriteria per alternatif '!F4/'Kriteria per alternatif '!F5)` | Formula normalisasi cost C2 tidak menggunakan rentang penuh F4:F33 (hanya merujuk sel tunggal F4). Nilai kebetulan benar karena F4=2 adalah nilai minimum saat ini, namun akan salah jika data harga berubah. |
| `SAW (FIX narsum 2)` | `C23` | `A3` | `=MIN('Kriteria per alternatif '!F4)/'Kriteria per alternatif '!F6` | Formula normalisasi cost C2 tidak menggunakan rentang penuh F4:F33 (hanya merujuk sel tunggal F4). Nilai kebetulan benar karena F4=2 adalah nilai minimum saat ini, namun akan salah jika data harga berubah. |
| `SAW (FIX narsum 2)` | `C24` | `A4` | `=MIN('Kriteria per alternatif '!F4)/'Kriteria per alternatif '!F7` | Formula normalisasi cost C2 tidak menggunakan rentang penuh F4:F33 (hanya merujuk sel tunggal F4). Nilai kebetulan benar karena F4=2 adalah nilai minimum saat ini, namun akan salah jika data harga berubah. |

**Tindakan Korektif Backend:** `SawService` di Laravel akan selalu menghitung $\min_i(X_{ij})$ secara dinamis terhadap seluruh alternatif aktif dalam cakupan perhitungan, sehingga tidak pernah mewarisi bug sel tunggal `F4` tersebut.
