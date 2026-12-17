# Audit Find My Match · Cloudie Glow

**Kesimpulan:** AHP menentukan bobot kriteria dan menguji konsistensi jawaban. SAW memakai bobot tersebut untuk memeringkat produk. Hasil personal tidak menggantikan rekomendasi umum. Audit ini menilai implementasi dan perilaku aplikasi, bukan kebenaran klinis klaim produk.

## Flowchart implementasi personal

Buka pratinjau Markdown yang mendukung Mermaid untuk melihat diagram.

```mermaid
flowchart TD
    A([Mulai konsultasi]) --> B[/Isi jenis kulit, anggaran, merek dan mode peringkat/]
    B --> C{Sudah ada bobot konsisten?}
    C -- Tidak --> D[Bandingkan 5 kriteria dalam 10 pasangan]
    D -- Simpan sementara --> E[Simpan draf tanpa menghitung]
    E -- Lanjutkan --> D
    D -- Hitung di pertanyaan 10 --> F{Jawaban lengkap dan valid?}
    F -- Tidak --> G[Pop-up dan perbaiki jawaban]
    G --> D
    F -- Ya --> H[AHP: susun matriks resiprokal 5 × 5]
    H --> I[Normalisasi kolom dan rata-ratakan baris menjadi bobot]
    I --> J[Hitung lambda maks, CI dan CR]
    J --> K{"CR ≤ 0,10?"}
    K -- Tidak --> L[Simpan jawaban, tampilkan peringatan dan saran pasangan]
    L --> D
    K -- Ya --> M{Mode SAW}
    C -- Ya, hanya ubah filter --> M
    M -- all_products --> N[Gunakan seluruh produk aktif]
    M -- filtered_only --> O[Saring klaim kulit, merek dan harga sebelum normalisasi]
    O --> P{Ada kandidat?}
    P -- Ya --> Q[Normalisasi benefit dan cost]
    N --> Q
    Q --> R[Jumlahkan kontribusi berbobot dan urutkan skor menurun]
    R --> S[Terapkan filter tampilan untuk mode seluruh produk]
    S --> T{Ada produk yang tampil?}
    T -- Ya --> U([Hasil personal, perbandingan umum dan detail hitung])
    T -- Tidak --> V[Pop-up: ubah atau reset filter]
    P -- Tidak --> V
    V --> M
    U -- Ganti mode --> M
    classDef ahp fill:#fce8f2,stroke:#ae497c,color:#382d39
    classDef saw fill:#e3f2fd,stroke:#4881ac,color:#253956
    classDef warn fill:#fff5db,stroke:#b37919,color:#603817
    class H,I,J,K ahp
    class M,N,O,P,Q,R,S,T saw
    class G,L,V warn
```

## Pemeriksaan rumus dan data

| Tahap | Implementasi yang diperiksa |
|---|---|
| [Wizard](app/Http/Controllers/ConsumerWizardController.php) | Pasangan dibentuk dari kriteria aktif sesuai urutan tampilan: n(n−1)/2. Untuk lima kriteria ada sepuluh pasangan. Sama penting = 1, pilihan kiri = s, kanan = 1/s. |
| [AHP](app/Services/AhpService.php) | Diagonal 1, pasangan balik resiprokal. Setiap elemen dibagi jumlah kolomnya. Rata-rata baris menghasilkan w dengan total 1. Pendekatan λmaks = rata-rata komponen (Aw)ᵢ/wᵢ. CI = (λmaks−n)/(n−1), CR = CI/RI. |
| Konsistensi | Di atas 0,10, sistem menyarankan hingga tiga pasangan berdasarkan ketidaksesuaian perbandingan dalam kelompok tiga kriteria. Tidak mengoreksi jawaban otomatis. |
| [SAW](app/Services/SawService.php) | Benefit: rᵢⱼ = xᵢⱼ / maksimum kolom. Cost: rᵢⱼ = minimum kolom / xᵢⱼ. Skor Vᵢ = Σⱼ wⱼ rᵢⱼ. C2 adalah skor biaya; filter harga bukan tambahan bobot. |
| [Peringkat](app/Services/RankingService.php) | Skor tertinggi diprioritaskan. Mode seluruh produk mempertahankan posisi global, sehingga produk pertama setelah filter belum tentu peringkat 1. Mode pilihan menghitung ulang pembagi sehingga skor dapat berubah. |

**Batas interpretasi:** jenis kulit dapat menyaring klaim produk jika pengguna mengaktifkan filter. Ini bukan pengali skor personal. Kulit berminyak menerima klaim khusus berminyak, kombinasi dan berminyak, serta semua jenis kulit. Kombinasi menerima dua kategori terakhir. Lainnya hanya menerima klaim semua jenis kulit; belum yakin tidak menyaring. Personalisasi berasal dari bobot jawaban, merek, anggaran dan cakupan peringkat. Saat harga aktual tidak tersedia, filter dapat memakai rubrik C2. Jumlah pertanyaan mengikuti jumlah pasangan kriteria aktif.

## Temuan dan koreksi

- [Wizard AHP](resources/views/public/wizard/ahp.blade.php): tombol hitung semula selalu terlihat. Sekarang hanya pada kartu terakhir, bukan pada ringkasan. Draf parsial tidak terkena validasi pengiriman akhir.
- [Layout publik](resources/views/layouts/app.blade.php): dialog untuk kesalahan formulir, peringatan sesi dan peringatan interaktif. Detail koreksi tetap dapat dibaca setelah dialog ditutup.
- [Hasil](resources/views/public/wizard/results.blade.php): peringatan filter kosong dan narasi untuk bobot tertinggi yang sama. Detail hitung lama diblokir bila revisi AHP tidak konsisten.
- [Tes regresi](tests/Feature/PersonalRecommendationWizardTest.php): cek bobot sama, revisi tidak konsisten setelah hasil valid, isolasi sesi, draf, filter dan pemulihan.

## Uji ulang

Jalankan `npm.cmd run build` dan `php vendor/bin/phpunit` dengan database pengujian terpisah. Untuk uji browser:

1. Klik berikutnya tanpa memilih: peringatan muncul. Isi satu jawaban dan simpan sementara: draf tersimpan.
2. Isi semua dengan Sama Penting kecuali pasangan pertama, pilih kiri skala 9. Di kartu 10, hitung. Hasil observasi: CR 0,1513; muncul dialog dan saran revisi, bukan hasil SAW.
3. Kembalikan pasangan pertama ke Sama Penting. Hitung ulang: CR 0,0000, masing-masing bobot 20%, hasil SAW tampil.
