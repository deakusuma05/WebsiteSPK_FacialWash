@extends('layouts.app')

@section('title', 'Cloudie Glow — Rekomendasi Facial Wash Kulit Berminyak (AHP & SAW)')

@section('content')
    {{-- 5-9. Dreamy Pink-Blue Cloud Hero Section --}}
    <section class="relative bg-cloudie-hero overflow-hidden border-b-2 border-[#DECBE2]">
        <div class="pointer-events-none select-none absolute inset-0 overflow-hidden" aria-hidden="true">
            <div class="absolute -top-24 -right-24 w-96 h-96 rounded-full bg-[#C5E3FA]/55 blur-3xl"></div>
            <div class="absolute bottom-0 -left-24 w-96 h-96 rounded-full bg-[#F8C8DC]/55 blur-3xl"></div>
            <svg class="animate-twinkle absolute top-14 left-[44%] w-6 h-6 text-signature-pink" viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2L13.8 8.2L20 10L13.8 11.8L12 18L10.2 11.8L4 10L10.2 8.2L12 2Z"/>
            </svg>
            <svg class="animate-twinkle absolute bottom-14 right-[42%] w-5 h-5 text-[#4A8BC2]" style="animation-delay: 1.2s;" viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2L13.8 8.2L20 10L13.8 11.8L12 18L10.2 11.8L4 10L10.2 8.2L12 2Z"/>
            </svg>
        </div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                <div class="lg:col-span-7 space-y-6 text-center lg:text-left">
                    <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white border-2 border-[#C5E3FA] shadow-xs text-xs font-bold text-[#255075]">
                        <i data-lucide="cloud-sun" class="w-4 h-4 text-signature-pink"></i>
                        <span>Your Skin, Your Priorities, Your Glow.</span>
                    </div>

                    <h1 class="font-editorial text-4xl sm:text-5xl lg:text-[56px] font-bold text-deep-plum leading-[1.12] tracking-tight">
                        Find Your Perfect <span class="italic text-signature-pink">Cleanser.</span>
                    </h1>

                    <p class="text-base sm:text-lg text-berry-text leading-relaxed max-w-2xl mx-auto lg:mx-0">
                        Bingung memilih <strong>facial wash untuk kulit berminyak</strong>? Sesuaikan pencarian dengan hal yang paling kamu utamakan, mulai dari kesesuaian jenis kulit, harga, kandungan aktif, popularitas brand, hingga tekstur pembersihnya.
                    </p>

                    <div class="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-4 pt-2">
                        <a href="{{ route('find-my-match') }}"
                           class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-7 py-3.5 rounded-full bg-signature-pink text-white font-semibold text-sm sm:text-base shadow-[0_10px_24px_-6px_rgba(232,121,174,0.65)] hover:bg-[#d9629b] hover:-translate-y-0.5 transition">
                            <i data-lucide="wand-sparkles" class="w-4 h-4"></i>
                            <span>Find My Match</span>
                        </a>
                        <a href="{{ route('discover') }}"
                           class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-7 py-3.5 rounded-full bg-white text-[#255075] border-2 border-[#BBDDF8] font-semibold text-sm sm:text-base shadow-xs hover:border-signature-pink hover:text-signature-pink transition">
                            <i data-lucide="compass" class="w-4 h-4"></i>
                            <span>Explore Products</span>
                        </a>
                    </div>

                    <div class="pt-2 flex flex-wrap items-center justify-center lg:justify-start gap-3 text-xs font-semibold">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white border border-[#E4D3E2] text-deep-plum shadow-2xs">
                            <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-signature-pink"></i>
                            Langsung coba tanpa login
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white border border-[#C5E3FA] text-[#255075] shadow-2xs">
                            <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-[#3A7BB8]"></i>
                            Metode AHP &amp; SAW (CR ≤ 0,10)
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white border border-[#E4D3E2] text-deep-plum shadow-2xs">
                            <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-signature-pink"></i>
                            Khusus kulit berminyak
                        </span>
                    </div>
                </div>

                {{-- Right Stacked Editorial Hero Frame --}}
                <div class="lg:col-span-5">
                    <div class="relative mx-auto max-w-md lg:max-w-none">
                        <div class="absolute inset-0 translate-x-3.5 translate-y-3.5 rounded-[28px] bg-gradient-to-br from-[#C5E3FA] via-[#E5DDF8] to-[#F8C8DC] border-2 border-[#B5D8F6]" aria-hidden="true"></div>

                        <div class="relative bg-white rounded-[28px] border-2 border-[#DECBE2] shadow-[0_22px_48px_-12px_rgba(56,45,57,0.20)] p-5 sm:p-6 space-y-4">
                            <div class="relative aspect-[16/9] rounded-[20px] overflow-hidden border border-[#C5E3FA] bg-[#EEF7FE]">
                                <img src="{{ asset('images/cloudie-hero-products.png') }}"
                                     alt="Lima produk facial wash pilihan Cloudie Glow dalam komposisi iklan skincare profesional"
                                     class="w-full h-full object-cover">
                                <span class="absolute top-3 left-3 px-3 py-1 rounded-full bg-white/95 backdrop-blur-xs border border-[#C5E3FA] text-[11px] font-bold text-[#255075] shadow-xs">
                                    Cloudie Glow • AHP + SAW
                                </span>
                            </div>

                            <div class="grid grid-cols-5 gap-2">
                                @foreach ($criteria as $criterion)
                                    <div class="p-2.5 rounded-2xl text-center border {{ $criterion->isCost() ? 'bg-[#E7F4FE] border-[#BBDDF8]' : 'bg-[#FFF2F8] border-[#F4CFE2]' }}">
                                        <span class="text-xs font-bold block {{ $criterion->isCost() ? 'text-[#255075]' : 'text-signature-pink' }}">
                                            {{ $criterion->code }}
                                        </span>
                                        <span class="text-[10px] font-semibold text-deep-plum block mt-0.5">
                                            {{ ucfirst($criterion->attribute) }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>

                            <div class="p-3 rounded-2xl bg-[#EEF7FE] border border-[#C5E3FA] text-xs text-[#255075] flex items-start gap-2.5">
                                <i data-lucide="sparkles" class="w-4 h-4 text-signature-pink shrink-0 mt-0.5"></i>
                                <span>
                                    Membandingkan <strong>{{ $stats['products_count'] }} produk facial wash</strong> dari {{ $stats['brands_count'] }} brand berdasarkan {{ count($criteria) }} kriteria penilaian.
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 10. Database Statistics Section --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 relative z-10">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="cloudie-frame-pink rounded-[22px] p-5 sm:p-6">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-bold text-berry-text">Produk Dinilai</span>
                    <span class="w-9 h-9 rounded-xl bg-[#FCE8F2] border border-[#F3C6DE] flex items-center justify-center text-signature-pink">
                        <i data-lucide="droplets" class="w-4 h-4"></i>
                    </span>
                </div>
                <p class="font-editorial text-3xl font-bold text-deep-plum">{{ $stats['products_count'] }}</p>
                <p class="text-xs text-berry-text mt-1 font-medium">Alternatif facial wash (A1–A30)</p>
            </div>

            <div class="cloudie-frame rounded-[22px] p-5 sm:p-6">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-bold text-[#255075]">Pilihan Brand</span>
                    <span class="w-9 h-9 rounded-xl bg-[#E3F2FD] border border-[#BBDDF8] flex items-center justify-center text-[#255075]">
                        <i data-lucide="award" class="w-4 h-4"></i>
                    </span>
                </div>
                <p class="font-editorial text-3xl font-bold text-deep-plum">{{ $stats['brands_count'] }}</p>
                <p class="text-xs text-[#255075] mt-1 font-medium">Merek skincare terdaftar</p>
            </div>

            <div class="cloudie-frame-pink rounded-[22px] p-5 sm:p-6">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-bold text-berry-text">Kriteria Seleksi</span>
                    <span class="w-9 h-9 rounded-xl bg-[#EFEAFA] border border-[#D8CEF4] flex items-center justify-center text-deep-plum">
                        <i data-lucide="sliders-horizontal" class="w-4 h-4"></i>
                    </span>
                </div>
                <p class="font-editorial text-3xl font-bold text-deep-plum">{{ $stats['criteria_count'] }}</p>
                <p class="text-xs text-berry-text mt-1 font-medium">4 Benefit &amp; 1 Cost (C1–C5)</p>
            </div>

            <div class="cloudie-frame rounded-[22px] p-5 sm:p-6">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-bold text-[#255075]">Total Skor Data</span>
                    <span class="w-9 h-9 rounded-xl bg-[#E3F2FD] border border-[#BBDDF8] flex items-center justify-center text-[#255075]">
                        <i data-lucide="grid-3x3" class="w-4 h-4"></i>
                    </span>
                </div>
                <p class="font-editorial text-3xl font-bold text-deep-plum">{{ $stats['evaluations_count'] }}</p>
                <p class="text-xs text-[#255075] mt-1 font-medium">Penilaian produk lengkap</p>
            </div>
        </div>
    </section>

    {{-- 11. Featured Products Section --}}
    <section class="mt-20 py-16 bg-gradient-to-b from-[#EAF5FE]/85 via-[#F6F0FC]/70 to-[#FCEBF4]/80 border-y border-[#DCE6F5]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
                <div>
                    <span class="inline-block px-3 py-1 rounded-full bg-white border border-[#C5E3FA] text-xs font-bold uppercase tracking-wider text-[#255075]">
                        Top Picks
                    </span>
                    <h2 class="font-editorial text-3xl sm:text-4xl font-bold text-deep-plum mt-2">
                        {{ $publishedSawSession ? 'Facial Wash Peringkat Teratas' : 'Pilihan Produk Facial Wash' }}
                    </h2>
                    <p class="text-sm text-berry-text mt-2 max-w-2xl">
                        @if ($publishedSawSession)
                            Urutan teratas dari hasil perhitungan Rekomendasi Umum berdasarkan penggabungan bobot prioritas kedua narasumber.
                        @else
                            Daftar produk facial wash kulit berminyak yang dinilai dalam sistem.
                        @endif
                    </p>
                </div>
                <div class="flex flex-wrap gap-2.5 shrink-0">
                    <a href="{{ route('recommendations.general') }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-signature-pink text-white text-sm font-semibold hover:bg-[#d9629b] transition">
                        <span>Lihat Ranking Lengkap</span>
                    </a>
                    <a href="{{ route('discover') }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-white border border-[#D8CBE2] shadow-xs text-sm font-semibold text-deep-plum hover:border-signature-pink transition">
                        <span>Semua Produk</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-7">
                @foreach ($featuredProducts as $product)
                    <x-product-card
                        :product="$product"
                        :rankResult="$rankingByProductId[$product->id] ?? null"
                    />
                @endforeach
            </div>
        </div>
    </section>

    {{-- 12. How It Works Section --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-20">
        <div class="relative">
            <div class="absolute inset-0 translate-x-3 translate-y-3 rounded-[32px] bg-[#C5E3FA]/70 border border-[#A8D3F5]" aria-hidden="true"></div>
            <div class="relative bg-white rounded-[32px] border-2 border-[#DCE8F6] shadow-[0_20px_44px_-12px_rgba(56,45,57,0.15)] p-8 sm:p-12">
                <div class="text-center max-w-2xl mx-auto mb-12">
                    <span class="inline-block px-3 py-1 rounded-full bg-[#E3F2FD] text-xs font-bold uppercase tracking-wider text-[#255075]">
                        How It Works
                    </span>
                    <h2 class="font-editorial text-3xl sm:text-4xl font-bold text-deep-plum mt-2">
                        Alur Penentuan Rekomendasi
                    </h2>
                    <p class="text-sm text-berry-text mt-2">
                        Empat langkah singkat untuk mendapatkan urutan facial wash yang paling pas dengan kebutuhanmu.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    @php
                        $steps = [
                            [
                                'num' => '01',
                                'icon' => 'sparkles',
                                'tone' => 'pink',
                                'title' => 'Tentukan Preferensi',
                                'desc' => 'Pilih kondisi kulitmu, filter merek favorit bila ada, dan pilih cakupan produk yang ingin dirangking.',
                            ],
                            [
                                'num' => '02',
                                'icon' => 'scale',
                                'tone' => 'blue',
                                'title' => 'Bandingkan Kriteria',
                                'desc' => 'Jawab '.intdiv(count($criteria) * (count($criteria) - 1), 2).' pertanyaan perbandingan antar kriteria memakai skala 1–9 sesuai pertimbangan pribadimu.',
                            ],
                            [
                                'num' => '03',
                                'icon' => 'shield-check',
                                'tone' => 'pink',
                                'title' => 'Cek Konsistensi AHP',
                                'desc' => 'Sistem menghitung bobot prioritas sekaligus memeriksa nilai Consistency Ratio agar penilaian tetap selaras.',
                            ],
                            [
                                'num' => '04',
                                'icon' => 'trophy',
                                'tone' => 'blue',
                                'title' => 'Lihat Peringkat SAW',
                                'desc' => 'Nilai produk dinormalisasi dan diurutkan mulai dari skor tertinggi lengkap dengan alasan keunggulannya.',
                            ],
                        ];
                    @endphp

                    @foreach ($steps as $step)
                        <div class="{{ $step['tone'] === 'blue' ? 'bg-[#F2F9FE] border-[#C5E3FA]' : 'bg-[#FFF5FA] border-[#F4CFE2]' }} rounded-[22px] border-2 p-6 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between mb-4">
                                    <span class="w-11 h-11 rounded-2xl bg-white border border-soft-border shadow-2xs {{ $step['tone'] === 'blue' ? 'text-[#255075]' : 'text-signature-pink' }} flex items-center justify-center">
                                        <i data-lucide="{{ $step['icon'] }}" class="w-5 h-5"></i>
                                    </span>
                                    <span class="font-editorial text-2xl font-bold {{ $step['tone'] === 'blue' ? 'text-[#5A97CE]' : 'text-signature-pink' }}">{{ $step['num'] }}</span>
                                </div>
                                <h3 class="font-sans text-base font-bold text-deep-plum mb-2">{{ $step['title'] }}</h3>
                                <p class="text-xs text-berry-text leading-relaxed">{{ $step['desc'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- 13. Five Criteria Section --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-24">
        <div class="text-center max-w-2xl mx-auto mb-10">
            <span class="inline-block px-3 py-1 rounded-full bg-white border border-[#F3C6DE] text-xs font-bold uppercase tracking-wider text-signature-pink">
                Kriteria Penilaian
            </span>
            <h2 class="font-editorial text-3xl sm:text-4xl font-bold text-deep-plum mt-2">
                Lima Aspek yang Dinilai pada Setiap Produk
            </h2>
            <p class="text-sm text-berry-text mt-2">
                Seluruh {{ $stats['products_count'] }} alternatif produk dinilai pada {{ count($criteria) }} kriteria yang sama agar perbandingannya adil.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6">
            @php
                $critIcons = [
                    'C1' => 'smile-plus',
                    'C2' => 'wallet',
                    'C3' => 'flask-conical',
                    'C4' => 'badge-check',
                    'C5' => 'waves',
                ];
            @endphp
            @foreach ($criteria as $criterion)
                <div class="{{ $criterion->isCost() ? 'cloudie-frame' : 'cloudie-frame-pink' }} rounded-[22px] p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <span class="w-10 h-10 rounded-2xl {{ $criterion->isCost() ? 'bg-[#E3F2FD] text-[#255075] border border-[#BBDDF8]' : 'bg-[#FCE8F2] text-signature-pink border border-[#F4CFE2]' }} flex items-center justify-center">
                                <i data-lucide="{{ $critIcons[$criterion->code] ?? 'star' }}" class="w-5 h-5"></i>
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $criterion->isCost() ? 'bg-[#E3F2FD] text-[#255075] border border-[#BBDDF8]' : 'bg-[#FCE8F2] text-deep-plum border border-[#F4CFE2]' }}">
                                {{ $criterion->code }} • {{ ucfirst($criterion->attribute) }}
                            </span>
                        </div>
                        <h3 class="font-sans text-base font-bold text-deep-plum mb-1.5">{{ $criterion->name }}</h3>
                        <p class="text-xs text-berry-text leading-relaxed mb-4">
                            {{ $criterion->description }}
                        </p>
                    </div>
                    <div class="pt-3 border-t border-soft-border flex items-center justify-between text-[11px] text-berry-text font-medium">
                        <span>Rentang skor {{ $criterion->scale_min }}–{{ $criterion->scale_max }}</span>
                        <span class="px-2 py-0.5 rounded-full bg-[#EEF7FE] text-[#255075] font-semibold">
                            {{ $criterion->isCost() ? 'Makin rendah makin hemat' : 'Makin tinggi makin baik' }}
                        </span>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- 14. General Recommendation Section --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-24">
        <div class="relative">
            <div class="absolute inset-0 translate-x-3 translate-y-3 rounded-[32px] bg-gradient-to-r from-[#F8C8DC] to-[#C5E3FA]" aria-hidden="true"></div>
            <div class="relative bg-white rounded-[32px] border-2 border-[#DECBE2] shadow-[0_18px_40px_-10px_rgba(56,45,57,0.16)] p-8 sm:p-10 space-y-6">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    <div class="space-y-2.5 max-w-2xl">
                        <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full text-xs font-bold {{ $publishedSawSession ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-[#E3F2FD] text-[#255075] border border-[#BBDDF8]' }}">
                            <i data-lucide="{{ $publishedSawSession ? 'crown' : 'clock' }}" class="w-3.5 h-3.5 text-signature-pink"></i>
                            <span>{{ $publishedSawSession ? 'Rekomendasi Umum Tersedia' : 'Rekomendasi Umum Sedang Disiapkan' }}</span>
                        </div>

                        <h2 class="font-editorial text-2xl sm:text-3xl font-bold text-deep-plum">
                            Rekomendasi Umum (Gabungan Narasumber N1 &amp; N2)
                        </h2>
                        <p class="text-sm text-berry-text leading-relaxed">
                            Perangkingan umum dihitung dari rata-rata ukur (<em>Geometric Mean</em>) perbandingan kriteria Narasumber 1 dan Narasumber 2, lalu diolah dengan metode SAW untuk seluruh produk dalam perhitungan.
                        </p>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-3 shrink-0">
                        <a href="{{ route('recommendations.general') }}"
                           class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-full bg-signature-pink text-white text-sm font-semibold shadow-sm hover:bg-[#d9629b] transition">
                            <i data-lucide="trophy" class="w-4 h-4"></i>
                            <span>Buka Rekomendasi Umum</span>
                        </a>
                        <a href="{{ route('products.compare') }}"
                           class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-full bg-[#E3F2FD] text-[#255075] text-sm font-semibold border border-[#BBDDF8] hover:border-signature-pink hover:text-signature-pink transition">
                            <span>Bandingkan Top 3</span>
                        </a>
                    </div>
                </div>

                @if ($publishedSawSession)
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2 border-t border-soft-border">
                        @foreach ($publishedSawSession->rankingResults->take(3) as $topRow)
                            <div class="p-4 rounded-2xl border {{ $topRow->rank_position === 1 ? 'bg-[#FFF5FA] border-[#E879AE]' : 'bg-[#F4F9FE] border-[#C5E3FA]' }} flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <span class="text-xs font-bold {{ $topRow->rank_position === 1 ? 'text-signature-pink' : 'text-[#255075]' }}">
                                        Peringkat #{{ $topRow->rank_position }} • {{ $topRow->brand_name_snapshot }}
                                    </span>
                                    <p class="text-sm font-bold text-deep-plum truncate mt-0.5">{{ $topRow->product_name_snapshot }}</p>
                                </div>
                                <span class="font-mono text-sm font-bold px-3 py-1 rounded-full bg-white border border-soft-border shrink-0">
                                    {{ number_format((float) $topRow->preference_score, 4, ',', '.') }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- 15. FAQ Section --}}
    <section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-24">
        <div class="text-center mb-10">
            <span class="inline-block px-3 py-1 rounded-full bg-white border border-[#C5E3FA] text-xs font-bold uppercase tracking-wider text-[#255075]">
                FAQ
            </span>
            <h2 class="font-editorial text-3xl sm:text-4xl font-bold text-deep-plum mt-2">
                Pertanyaan Seputar Cloudie Glow
            </h2>
        </div>

        <div x-data="{ openIdx: 0 }" class="space-y-4">
            @foreach ($faqs as $idx => $faq)
                <div class="cloudie-frame rounded-[20px] overflow-hidden">
                    <button type="button"
                            @click="openIdx = (openIdx === {{ $idx }} ? null : {{ $idx }})"
                            :aria-expanded="openIdx === {{ $idx }}"
                            class="w-full px-6 py-4 text-left flex items-center justify-between gap-4 bg-white">
                        <span class="text-sm sm:text-base font-bold text-deep-plum">{{ $faq['q'] }}</span>
                        <span class="w-8 h-8 rounded-full bg-[#E3F2FD] text-[#255075] border border-[#C5E3FA] flex items-center justify-center shrink-0 transition-transform duration-200"
                              :class="openIdx === {{ $idx }} ? 'rotate-180 bg-signature-pink text-white border-signature-pink' : ''">
                            <i data-lucide="chevron-down" class="w-4 h-4"></i>
                        </span>
                    </button>
                    <div x-show="openIdx === {{ $idx }}" x-transition style="{{ $idx === 0 ? '' : 'display: none;' }}" class="px-6 pb-5 text-sm text-berry-text leading-relaxed border-t border-soft-border bg-[#FCFAFE] pt-3.5">
                        {{ $faq['a'] }}
                    </div>
                </div>
            @endforeach
        </div>

        <div class="text-center mt-6">
            <a href="{{ route('faq') }}" class="text-xs font-bold text-[#255075] hover:text-signature-pink underline">
                Lihat seluruh pertanyaan &amp; penjelasan lengkap →
            </a>
        </div>
    </section>
@endsection
