# 02 — Data Dictionary & Baseline Dataset Audit (Cloudie Glow)

> **Sumber Data Utama:** `reference/Kelompok 9-Final Project SPK (2).xlsx`
> **Dataset Version Code:** `DS-2026-V1-BASELINE`
> **Baseline JSON Terverifikasi:** `data/verified_baseline_dataset.json`
> **Catatan Privasi:** Identitas pribadi narasumber telah dianonimisasi menjadi N1 dan N2 sesuai aturan privasi proyek.

## 1. Ringkasan Dataset Baseline

| Metrik | Nilai Aktual | Status |
|---|---:|---|
| Jumlah Alternatif Produk | 30 (`A1`–`A30`) | Terverifikasi sesuai sheet `Kriteria per alternatif ` |
| Jumlah Brand Unik | 29 brand | `La Roche-Posay` memiliki 2 produk (`A10`, `A19`) |
| Jumlah Kriteria | 5 (`C1`–`C5`) | 4 Benefit (`C1, C3, C4, C5`), 1 Cost (`C2`) |
| Total Nilai Matriks Keputusan | 150 nilai (`30 × 5`) | Lengkap, 0 null, 0 duplikasi |
| Jumlah Narasumber AHP | 2 (`N1`, `N2`, dianonimisasi) | `N1` terkonfirmasi; `N2` revisi menunggu bukti konfirmasi ulang |
| Status Publikasi Gabungan AIJ | Belum dipublikasikan | Masih berstatus **simulasi** sampai konfirmasi ulang `N2` sah |
| Harga Aktual (Rp) & Volume Kemasan | Belum tersedia di workbook | Disimpan sebagai `null` (belum terverifikasi), **tidak dikarang** |

## 2. Master Kriteria & Rubrik Penilaian (Status: Draft / Usulan)

Seluruh rubrik skala berikut diambil langsung dari sheet `Kriteria per alternatif ` (baris 37–79) dan `Data Informasi`. Karena pada workbook tertulis *"Skor usulan"* / *"usulan awal"*, seluruh rubrik ditandai dengan status **`draft`** sampai disahkan oleh admin/peneliti.

| Kode | Nama Kriteria | Atribut | Rentang Skala | Status Rubrik | Keterangan |
|---|---|---|---|---|---|
| `C1` | Sasaran jenis kulit | **Benefit** | 1–4 | `draft` | Kesesuaian klaim sasaran jenis kulit pada kemasan/informasi resmi produk untuk kulit berminyak. |
| `C2` | Harga per 100 ml | **Cost** | 1–5 | `draft` | Kategori rentang harga per 100 ml produk (semakin kecil skor semakin terjangkau / Cost). |
| `C3` | Kandungan bahan aktif | **Benefit** | 1–4 | `draft` | Keberadaan bahan aktif kandidat untuk kulit berminyak (Salicylic Acid, Niacinamide, Zinc PCA, Tea Tree Oil, Glycolic Acid, Activated Charcoal). |
| `C4` | Pengenalan brand | **Benefit** | 1–4 | `draft` | Tingkat pengenalan merek berdasarkan wawancara responden (mengukur pengenalan brand, bukan kualitas dermatologis). |
| `C5` | Tekstur produk | **Benefit** | 1–4 | `draft` | Tekstur produk sebelum dicampur air/dibusakan berdasarkan informasi resmi atau pengamatan produk. |

### Rubrik C1 — Sasaran jenis kulit (`draft`)

| Kode Skala | Skor | Keterangan | Status |
|---|---:|---|---|
| `S4` | 1 | Jenis kulit lain tanpa klaim kulit berminyak | `draft` |
| `S3` | 2 | Semua jenis kulit | `draft` |
| `S2` | 3 | Kulit kombinasi dan berminyak | `draft` |
| `S1` | 4 | Khusus kulit berminyak | `draft` |

### Rubrik C2 — Harga per 100 ml (`draft`)

| Kode Skala | Skor | Keterangan | Status |
|---|---:|---|---|
| `H1` | 1 | Di bawah Rp25.000 (Sangat murah) | `draft` |
| `H2` | 2 | Rp25.000 – Rp49.999 (Murah) | `draft` |
| `H3` | 3 | Rp50.000 – Rp74.999 (Sedang) | `draft` |
| `H4` | 4 | Rp75.000 – Rp99.999 (Mahal) | `draft` |
| `H5` | 5 | Rp100.000 ke atas (Sangat mahal) | `draft` |

### Rubrik C3 — Kandungan bahan aktif (`draft`)

| Kode Skala | Skor | Keterangan | Status |
|---|---:|---|---|
| `K1` | 1 | Tidak mengandung keenam kandidat berdasarkan komposisi lengkap | `draft` |
| `K2` | 2 | Hanya mengandung Activated Charcoal dari enam kandidat | `draft` |
| `K3` | 3 | Tidak mengandung kelompok utama, tetapi mengandung Tea Tree Oil atau Glycolic Acid | `draft` |
| `K4` | 4 | Mengandung minimal satu dari Salicylic Acid, Niacinamide, atau Zinc PCA | `draft` |

### Rubrik C4 — Pengenalan brand (`draft`)

| Kode Skala | Skor | Keterangan | Status |
|---|---:|---|---|
| `B1` | 1 | Belum pernah mendengar merek tersebut | `draft` |
| `B2` | 2 | Pernah mendengar merek tersebut, tetapi belum mengetahui produk facial wash-nya | `draft` |
| `B3` | 3 | Mengetahui produk facial wash merek tersebut, tetapi belum pernah menggunakannya | `draft` |
| `B4` | 4 | Pernah menggunakan facial wash merek tersebut | `draft` |

### Rubrik C5 — Tekstur produk (`draft`)

| Kode Skala | Skor | Keterangan | Status |
|---|---:|---|---|
| `T1` | 1 | Cream dengan micro-beads (Prioritas rendah) | `draft` |
| `T2` | 2 | Cream / pasta (Alternatif) | `draft` |
| `T3` | 3 | Creamy foam / whipped foam / Liquid (Pendukung) | `draft` |
| `T4` | 4 | Gel / Gel-to-foam / Foam cleanser (Utama) | `draft` |

## 3. Daftar 30 Alternatif Produk (`A1`–`A30`) & Matriks Keputusan Bersama

| Kode | Nama Produk (Sesuai Excel) | Brand | C1 | C2 (Cost) | C3 | C4 | C5 | Status Verifikasi Bukti |
|---|---|---|---:|---:|---:|---:|---:|---|
| `A1` | Facerinna Low pH B5 Gel Cleanser | Facerinna | 1 | 2 | 1 | 2 | 4 | Parsial (Audit C1: `2`, C3: `1`; harga Rp aktual belum tersedia) |
| `A2` | Emina Bright Stuff for Acne Prone Skin Face Wash | Emina | 3 | 2 | 4 | 3 | 4 | Parsial (Audit C1: `4*`, C3: `4`; harga Rp aktual belum tersedia) |
| `A3` | Acnes Creamy Wash | Acnes | 3 | 2 | 1 | 3 | 3 | Parsial (Audit C1: `3`, C3: `1*`; harga Rp aktual belum tersedia) |
| `A4` | COSRX Low pH Good Morning Gel Cleanser | COSRX | 2 | 5 | 3 | 3 | 4 | Parsial (Audit C1: `2`, C3: `3`; harga Rp aktual belum tersedia) |
| `A5` | Cetaphil Oily Skin Cleanser | Cetaphil | 4 | 5 | 4 | 3 | 4 | Parsial (Audit C1: `3`, C3: `4*`; harga Rp aktual belum tersedia) |
| `A6` | Wardah Perfect Bright Creamy Foam Brightening Oil Control | Wardah | 3 | 2 | 4 | 4 | 4 | Parsial (Audit C1: `3`, C3: `4`; harga Rp aktual belum tersedia) |
| `A7` | Clean & Clear Daily Pore Cleanser | Clean & Clear | 4 | 2 | 4 | 3 | 4 | Parsial (Audit C1: `4*`, C3: `4`; harga Rp aktual belum tersedia) |
| `A8` | Sariayu Acne Care Facial Foam | Sariayu | 3 | 2 | 4 | 3 | 3 | Parsial (Audit C1: `4*`, C3: `4`; harga Rp aktual belum tersedia) |
| `A9` | Senka Perfect Whip Acne Care | Senka | 3 | 4 | 4 | 3 | 3 | Parsial (Audit C1: `4*`, C3: `4`; harga Rp aktual belum tersedia) |
| `A10` | La Roche-Posay Effaclar Foaming Gel Cleanser | La Roche-Posay | 2 | 5 | 4 | 3 | 4 | Parsial (Audit C1: `4`, C3: `4`; harga Rp aktual belum tersedia) |
| `A11` | Simple Kind To Skin Refreshing Facial Wash | Simple | 1 | 2 | 1 | 1 | 4 | Parsial (Audit C1: `2`, C3: `1`; harga Rp aktual belum tersedia) |
| `A12` | CeraVe Blemish Control Cleanser | CeraVe | 3 | 5 | 4 | 2 | 4 | Parsial (Audit C1: `3`, C3: `4`; harga Rp aktual belum tersedia) |
| `A13` | Acnemed Facial Wash for Oily Skin | Acnemed | 4 | 2 | 4 | 1 | 3 | Parsial (Audit C1: `4`, C3: `4`; harga Rp aktual belum tersedia) |
| `A14` | Safi White Expert Oil Control & Anti Acne Facial Cleanser | Safi | 3 | 2 | 4 | 2 | 3 | Parsial (Audit C1: `4*`, C3: `—`; harga Rp aktual belum tersedia) |
| `A15` | ELFormula Daily Gentle Low pH Facial Cleanser | ELFormula | 4 | 4 | 4 | 3 | 4 | Parsial (Audit C1: `—`, C3: `4`; harga Rp aktual belum tersedia) |
| `A16` | Bioderma Sébium Gel Moussant | Bioderma | 3 | 5 | 1 | 1 | 4 | Parsial (Audit C1: `3`, C3: `1`; harga Rp aktual belum tersedia) |
| `A17` | OXY Perfect Wash | OXY | 1 | 2 | 4 | 1 | 3 | Parsial (Audit C1: `4*`, C3: `—`; harga Rp aktual belum tersedia) |
| `A18` | ERHA Intense Oil Control Facial Wash | ERHA | 4 | 3 | 4 | 1 | 3 | Parsial (Audit C1: `4`, C3: `—`; harga Rp aktual belum tersedia) |
| `A19` | La Roche-Posay Effaclar Supramolecular Cleanser | La Roche-Posay | 4 | 5 | 4 | 3 | 4 | Parsial (Audit C1: `4`, C3: `4`; harga Rp aktual belum tersedia) |
| `A20` | Kahf Triple Action Oil and Comedo Defense Face Wash | Kahf | 4 | 2 | 4 | 4 | 2 | Parsial (Audit C1: `4`, C3: `4`; harga Rp aktual belum tersedia) |
| `A21` | Pigeon Teens Facial Foam Deep Cleansing & Oil Control | Pigeon Teens | 4 | 2 | 2 | 3 | 3 | Parsial (Audit C1: `4`, C3: `2`; harga Rp aktual belum tersedia) |
| `A22` | Hada Labo Tamagohada Ultimate Mild Peeling Face Wash | Hada Labo | 2 | 3 | 4 | 4 | 3 | Parsial (Audit C1: `2`, C3: `4`; harga Rp aktual belum tersedia) |
| `A23` | NMW Acne Cleanser | NMW | 4 | 5 | 4 | 1 | 4 | Parsial (Audit C1: `4`, C3: `4`; harga Rp aktual belum tersedia) |
| `A24` | HNH Skincare Facial Wash Acne Glow | HNH Skincare | 4 | 4 | 4 | 1 | 3 | Parsial (Audit C1: `4`, C3: `4`; harga Rp aktual belum tersedia) |
| `A25` | Auraderm Facial Wash Oily Skin | Auraderm | 4 | 4 | 1 | 2 | 2 | Parsial (Audit C1: `4`, C3: `—`; harga Rp aktual belum tersedia) |
| `A26` | Innisfree Volcanic Pore BHA Cleansing Foam | Innisfree | 3 | 5 | 4 | 3 | 3 | Parsial (Audit C1: `3`, C3: `4`; harga Rp aktual belum tersedia) |
| `A27` | Garnier Pure Active Anti-Acne White Foam | Garnier | 4 | 2 | 4 | 4 | 3 | Parsial (Audit C1: `4`, C3: `4`; harga Rp aktual belum tersedia) |
| `A28` | Eucerin DermoPure Pro Acne Cleansing Foam | Eucerin | 2 | 5 | 4 | 1 | 4 | Parsial (Audit C1: `2*`, C3: `4*`; harga Rp aktual belum tersedia) |
| `A29` | Biore Pore & Oil Clear Facial Foam | Biore | 4 | 3 | 1 | 4 | 3 | Parsial (Audit C1: `4*`, C3: `—`; harga Rp aktual belum tersedia) |
| `A30` | Scora Salicylic Acid Gentle Low pH Cleanser | Scora | 3 | 2 | 4 | 3 | 4 | Parsial (Audit C1: `4*`, C3: `4`; harga Rp aktual belum tersedia) |

## 4. Catatan Kelengkapan Data & Batasan Verifikasi

1. **Harga Aktual per 100 ml (`price_per_100ml_idr`):** Tidak tercantum secara numerik (Rp dan ml/gr) di workbook Excel—hanya skor kategori `C2` (`2` sampai `5`). Sesuai aturan proyek, aplikasi tidak akan menganggap skor `C2` sebagai harga aktual dan akan menampilkan keterangan keterbatasan sampai harga aktual diverifikasi melalui admin.
2. **Audit Bukti C1 & C3 (Kolom Q:T sheet `Kriteria per alternatif `):** Sejumlah produk memiliki tanda `*` atau `—` atau perbedaan dengan catatan kolom audit C1. Matriks aktif tetap mengikuti rentang resmi `E4:I33`, sedangkan status verifikasi produk ditandai **`partial_needs_verification`** (bukan `verified`).
3. **Kandungan Bahan Aktif & Foto Produk:** Daftar komposisi INCI terverifikasi dan URL foto produk berlisensi tidak terdapat di workbook Excel, sehingga disimpan sebagai `null` / belum tersedia sampai dilengkapi secara sah oleh admin.
4. **Sheet Legacy yang Tidak Digunakan:** Sheet `(awal) Kriteria per alternatif ` (skala C2 lama terbalik) dan sheet `SAW` lama diabaikan sebagai dataset aktif.
5. **Referensi Jurnal pada Workbook:**
   - https://ojs.stmik-banjarbaru.ac.id/index.php/progresif/article/view/1771
   - https://jurnal.mdp.ac.id/index.php/jatisi/article/view/13266
   - https://jurnal.upnyk.ac.id/index.php/telematika/article/view/9444/5709
