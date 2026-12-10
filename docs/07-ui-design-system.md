# 07 — Cloudie Glow UI/UX Design System

Dokumen ini merangkum identitas visual, token warna, tipografi, komponen antarmuka, dan panduan penulisan teks pada platform **Cloudie Glow — Pink Beauty Meets Dreamy Blue Clouds**.

---

## 1. Palet Warna & Design Tokens

Definisi CSS berada pada [`resources/css/app.css`](../resources/css/app.css):

| Token | Hex | Peran Visual |
|---|---|---|
| `--signature-pink` | `#E879AE` | Warna aksen utama, tombol CTA primer, badge peringkat `#1` |
| `--blush-pink` | `#F8C8DC` | Strip pengumuman, gradien latar lembut, border aksen hangat |
| `--pink-mist` | `#FFF2F8` | Permukaan input, latar pil ringan, highlight baris tabel Top 3 |
| `--dreamy-blue` | `#C5E3FA` | Bayangan belakang kartu (`.cloudie-frame`), border aksen biru awan |
| `--soft-sky` | `#E7F4FE` | Permukaan kartu informasi pendukung & header tabel |
| `--deep-sky` | `#255075` | Teks kontras tinggi di atas permukaan biru lembut (lulus kontras aksesibilitas) |
| `--cloud-lavender` | `#E5DDF8` | Transisi gradien awan antara pink dan biru |
| `--cloud-white` | `#FFFCFE` | Ruang visual bersih |
| `--berry-text` | `#794861` | Teks sekunder & keterangan |
| `--deep-plum` | `#382D39` | Teks utama & judul editorial |

---

## 2. Tipografi & Sistem Frame Berlapis

- **Heading Editorial:** `Playfair Display` (serif modern bergaya majalah kecantikan).
- **Body & Tabel Data:** `Plus Jakarta Sans` (mudah dibaca pada ukuran kecil, dipadukan `font-mono` untuk angka desimal AHP/SAW).
- **Frame Putih Berbayang Belakang (`.cloudie-frame` & `.cloudie-frame-pink`):**
  - Menggunakan latar putih murni (`#FFFFFF`) di atas kanvas pastel pink–biru agar batas setiap kartu terlihat tegas dan tidak menyatu dengan latar belakang.
  - Dilengkapi *offset pastel back-shadow* (`6px 7px 0px rgba(197, 227, 250, 0.82)` atau `rgba(248, 200, 220, 0.82)`) ditambah *ambient drop shadow* lembut.

---

## 3. Komponen Kartu Produk (`<x-product-card>`)

Implementasi berada pada [`resources/views/components/product-card.blade.php`](../resources/views/components/product-card.blade.php):
- Bingkai foto rasio persegi (`aspect-square`), latar putih bersih, `object-contain`.
- Menampilkan foto produk resmi bila `image_url` terisi, atau ilustrasi studio tekstur pembersih (`gel`, `foam`, `cream`) yang bebas hak cipta tanpa merek palsu.
- Menampilkan kode alternatif (`A1`–`A30`), nama brand, klaim jenis kulit, kisaran harga per 100 ml, badge peringkat & skor SAW (jika sesi rekomendasi aktif), tautan `+ Bandingkan`, serta tombol `Detail Produk`.
- Tanpa keranjang belanja, tombol beli, rating bintang fiktif, maupun ulasan karangan.

---

## 4. Responsivitas, Aksesibilitas & Gaya Bahasa

- **Breakpoint Responsif:** Diuji mulai dari mobile `375px` & `390px`, tablet `768px`, laptop `1024px`, hingga desktop `1440px` tanpa *horizontal overflow* (tabel lebar dibungkus `overflow-x-auto`).
- **Aksesibilitas:** Outline fokus terlihat jelas (`2px solid #E879AE`), setiap input memiliki `<label>`, kontras teks gelap di atas pastel terjaga, dan seluruh animasi menghormati `@media (prefers-reduced-motion: reduce)`.
- **Gaya Bahasa:** Menggunakan bahasa Indonesia yang lugas, natural, dan hangat bagi pengguna kulit berminyak tanpa istilah status mentah database maupun kalimat kaku.
