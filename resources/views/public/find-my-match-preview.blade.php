@extends('layouts.app')

@section('title', 'Find My Match — Konsultasi Prioritas Facial Wash')

@section('content')
    <section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-12">
        <div class="relative">
            <div class="absolute inset-0 translate-x-3 translate-y-3 rounded-[32px] bg-gradient-to-r from-[#C5E3FA] to-[#F8C8DC]" aria-hidden="true"></div>
            <div class="relative bg-white rounded-[32px] border-2 border-[#DECBE2] shadow-xl p-8 sm:p-12 text-center space-y-5">
                <div class="w-14 h-14 rounded-2xl bg-[#FFF2F8] border border-blush-pink text-signature-pink flex items-center justify-center mx-auto shadow-xs">
                    <i data-lucide="wand-sparkles" class="w-7 h-7"></i>
                </div>

                <span class="inline-block px-3.5 py-1 rounded-full bg-[#EEF7FE] text-xs font-bold text-[#255075] border border-[#C5E3FA]">
                    Rekomendasi Personal • AHP &amp; SAW
                </span>

                <h1 class="font-editorial text-3xl sm:text-4xl font-bold text-deep-plum">
                    Sesuaikan Rekomendasi Facial Wash dengan Prioritasmu
                </h1>

                <p class="text-sm sm:text-base text-berry-text max-w-2xl mx-auto leading-relaxed">
                    Setiap orang punya pertimbangan berbeda saat mencari sabun cuci muka untuk kulit berminyak. Lewat kuesioner singkat 10 perbandingan kriteria ini, sistem akan menghitung bobot pribadimu tanpa digabung dengan bobot narasumber.
                </p>

                <div class="pt-3 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('recommendations.general') }}" class="px-6 py-3 rounded-full bg-signature-pink text-white text-sm font-semibold hover:bg-[#d9629b] transition">
                        Lihat Rekomendasi Umum Sekarang
                    </a>
                    <a href="{{ route('discover') }}" class="px-6 py-3 rounded-full bg-[#EEF7FE] text-[#255075] border border-[#C5E3FA] text-sm font-semibold hover:border-signature-pink transition">
                        Jelajahi 30 Produk
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
