@extends('layouts.app')

@section('title', 'Find My Match — Beauty Consultation Wizard (Preview)')

@section('content')
    <section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-12">
        <div class="bg-cloudie-hero rounded-[32px] border border-soft-border shadow-cloudie p-8 sm:p-12 text-center space-y-5">
            <div class="w-14 h-14 rounded-2xl bg-white border border-blush-pink text-signature-pink flex items-center justify-center mx-auto shadow-xs">
                <i data-lucide="wand-sparkles" class="w-7 h-7"></i>
            </div>

            <span class="inline-block px-3.5 py-1 rounded-full bg-white text-xs font-semibold text-berry-text border border-soft-border">
                Beauty Consultation Wizard • AHP &amp; SAW
            </span>

            <h1 class="font-editorial text-3xl sm:text-4xl font-bold text-deep-plum">
                Find My Match — Segera Aktif Setelah Mesin AHP &amp; SAW
            </h1>

            <p class="text-sm sm:text-base text-berry-text max-w-2xl mx-auto leading-relaxed">
                Halaman konsultasi interaktif ini akan memandu Anda memilih preferensi kebutuhan (dari {{ $brandsCount }} brand terdata) serta mengisi <strong>10 perbandingan berpasangan skala Saaty 1–9</strong> untuk {{ $criteria->count() }} kriteria secara mudah. Perhitungan matematis backend diaktifkan pada <strong>Phase 4–5 &amp; Phase 8</strong> agar tidak pernah menggunakan skor dummy.
            </p>

            <div class="pt-3 flex flex-wrap justify-center gap-3">
                <a href="{{ route('discover') }}" class="px-6 py-3 rounded-full bg-signature-pink text-white text-sm font-semibold hover:bg-[#d9629b] transition">
                    Jelajahi 30 Produk Sekarang
                </a>
                <a href="{{ route('home') }}" class="px-6 py-3 rounded-full bg-white text-deep-plum border border-soft-border text-sm font-semibold hover:border-signature-pink transition">
                    Kembali ke Beranda
                </a>
            </div>
        </div>
    </section>
@endsection
