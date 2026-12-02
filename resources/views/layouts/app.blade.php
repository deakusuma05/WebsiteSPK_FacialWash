<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Cloudie Glow — Your Skin, Your Priorities, Your Glow.')</title>
    <meta name="description" content="Sistem Pendukung Keputusan Pemilihan Facial Wash untuk Kulit Berminyak Menggunakan Metode AHP dan SAW.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-cloud-white text-deep-plum selection:bg-blush-pink selection:text-deep-plum">

    {{-- 1. Blush Pink + Soft Dreamy Blue Announcement Strip --}}
    <div class="bg-gradient-to-r from-[#F8C8DC] via-[#F2D9F3] to-[#C5E3FA] border-b border-[#DEC8DF] text-deep-plum text-xs sm:text-[13px] py-2.5 px-4">
        <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-center gap-x-3 gap-y-1 text-center font-semibold">
            <span class="inline-flex items-center gap-1.5">
                <i data-lucide="sparkles" class="w-3.5 h-3.5 text-berry-text"></i>
                <span><strong>Cloudie Glow SPK</strong> — Pemilihan Facial Wash Khusus Kulit Berminyak</span>
            </span>
            <span class="hidden sm:inline text-berry-text/70">•</span>
            <span class="text-[#255075]">Metode Matematis <strong>AHP &amp; SAW</strong> Berbasis Data Terverifikasi</span>
        </div>
    </div>

    {{-- 2. Sticky Pure-White Beauty Editorial Navbar --}}
    <header x-data="{ mobileOpen: false }" class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-[#E2D2E5] shadow-[0_6px_24px_-10px_rgba(56,45,57,0.12)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between gap-4 h-20">
                {{-- Brand Logo --}}
                <a href="{{ route('home') }}" class="flex items-center gap-3 group shrink-0">
                    <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-blush-pink via-pink-mist to-dreamy-blue border border-white shadow-sm flex items-center justify-center transition-transform duration-300 group-hover:scale-105">
                        {{-- Original Cloud + Sparkle Emblem --}}
                        <svg class="w-7 h-7" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path d="M11.5 26.5H25C28.0376 26.5 30.5 24.0376 30.5 21C30.5 18.1872 28.3859 15.8686 25.6579 15.539C24.8495 11.8054 21.5262 9 17.5 9C12.8056 9 9 12.8056 9 17.5C9 17.8124 9.01684 18.121 9.04966 18.4247C6.99375 19.2089 5.5 21.1924 5.5 23.5C5.5 25.1569 6.84315 26.5 8.5 26.5H11.5Z" fill="white" stroke="#E879AE" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M27.5 7.5L28.3 9.7L30.5 10.5L28.3 11.3L27.5 13.5L26.7 11.3L24.5 10.5L26.7 9.7L27.5 7.5Z" fill="#E879AE"/>
                        </svg>
                    </div>
                    <div>
                        <span class="font-editorial text-xl sm:text-2xl font-bold tracking-tight text-deep-plum block leading-none">
                            Cloudie <span class="text-signature-pink italic font-semibold">Glow</span>
                        </span>
                        <span class="text-[11px] text-berry-text tracking-wide block mt-0.5">AHP &amp; SAW Decision Support</span>
                    </div>
                </a>

                {{-- 3. Search Bar (Desktop) --}}
                <form action="{{ route('discover') }}" method="GET" class="hidden md:flex flex-1 max-w-md mx-4">
                    <label for="navbar-search" class="sr-only">Cari produk facial wash atau brand</label>
                    <div class="relative w-full">
                        <i data-lucide="search" class="w-4 h-4 text-berry-text/70 absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input
                            id="navbar-search"
                            type="search"
                            name="q"
                            value="{{ request('q') }}"
                            placeholder="Cari facial wash atau nama brand..."
                            class="w-full pl-11 pr-4 py-2.5 rounded-full bg-pink-mist/70 border border-soft-border text-sm text-deep-plum placeholder:text-berry-text/60 focus:bg-white focus:border-signature-pink transition"
                        >
                    </div>
                </form>

                {{-- 4. Navigation Links --}}
                <nav class="hidden lg:flex items-center gap-1" aria-label="Navigasi Utama">
                    @php
                        $navItems = [
                            ['label' => 'Home', 'route' => 'home'],
                            ['label' => 'Discover', 'route' => 'discover'],
                            ['label' => 'Brands', 'route' => 'brands.index'],
                            ['label' => 'About', 'route' => 'about'],
                        ];
                    @endphp
                    @foreach ($navItems as $item)
                        @php $active = request()->routeIs($item['route']); @endphp
                        <a href="{{ route($item['route']) }}"
                           class="px-3.5 py-2 rounded-full text-sm font-medium transition {{ $active ? 'bg-pink-mist text-signature-pink font-semibold' : 'text-berry-text hover:text-deep-plum hover:bg-pink-mist/60' }}">
                            {{ $item['label'] }}
                        </a>
                    @endforeach

                    <a href="{{ route('find-my-match') }}"
                       class="ml-2 inline-flex items-center gap-2 px-4 py-2.5 rounded-full text-sm font-semibold text-white bg-signature-pink hover:bg-[#d9629b] shadow-sm transition">
                        <i data-lucide="wand-sparkles" class="w-4 h-4"></i>
                        <span>Find My Match</span>
                    </a>
                </nav>

                {{-- Mobile Menu Toggle --}}
                <button type="button"
                        @click="mobileOpen = !mobileOpen"
                        :aria-expanded="mobileOpen"
                        aria-label="Buka menu navigasi"
                        class="lg:hidden inline-flex items-center justify-center p-2.5 rounded-xl border border-soft-border bg-pink-mist/50 text-deep-plum">
                    <i data-lucide="menu" class="w-5 h-5" x-show="!mobileOpen"></i>
                    <i data-lucide="x" class="w-5 h-5" x-show="mobileOpen" style="display: none;"></i>
                </button>
            </div>

            {{-- Mobile Search + Nav Drawer --}}
            <div x-show="mobileOpen" x-transition style="display: none;" class="lg:hidden pb-5 pt-2 border-t border-soft-border space-y-3">
                <form action="{{ route('discover') }}" method="GET">
                    <label for="mobile-search" class="sr-only">Cari produk facial wash atau brand</label>
                    <div class="relative">
                        <i data-lucide="search" class="w-4 h-4 text-berry-text/70 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input id="mobile-search" type="search" name="q" value="{{ request('q') }}"
                               placeholder="Cari produk atau brand..."
                               class="w-full pl-10 pr-4 py-2.5 rounded-full bg-pink-mist/70 border border-soft-border text-sm">
                    </div>
                </form>
                <div class="flex flex-col gap-1">
                    <a href="{{ route('home') }}" class="px-3.5 py-2 rounded-xl text-sm font-medium hover:bg-pink-mist">Home</a>
                    <a href="{{ route('discover') }}" class="px-3.5 py-2 rounded-xl text-sm font-medium hover:bg-pink-mist">Discover</a>
                    <a href="{{ route('brands.index') }}" class="px-3.5 py-2 rounded-xl text-sm font-medium hover:bg-pink-mist">Brands</a>
                    <a href="{{ route('about') }}" class="px-3.5 py-2 rounded-xl text-sm font-medium hover:bg-pink-mist">About AHP–SAW</a>
                    <a href="{{ route('find-my-match') }}" class="mt-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-full text-sm font-semibold text-white bg-signature-pink">
                        <i data-lucide="wand-sparkles" class="w-4 h-4"></i>
                        <span>Find My Match</span>
                    </a>
                </div>
            </div>
        </div>
    </header>

    {{-- Main Page Content --}}
    <main class="flex-1">
        @yield('content')
    </main>

    {{-- 16. Dreamy Beauty Editorial Footer with Soft Blue + Blush Gradient --}}
    <footer class="bg-gradient-to-br from-[#FBE9F3] via-white to-[#E2F1FD] border-t-2 border-[#DECBE2] mt-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-8 pb-10 border-b border-soft-border">
                <div class="md:col-span-5 space-y-3">
                    <div class="flex items-center gap-2.5">
                        <span class="font-editorial text-2xl font-bold text-deep-plum">
                            Cloudie <span class="text-signature-pink italic">Glow</span>
                        </span>
                    </div>
                    <p class="text-sm font-medium text-berry-text italic">
                        “Your Skin, Your Priorities, Your Glow.”
                    </p>
                    <p class="text-xs text-berry-text/90 leading-relaxed max-w-md">
                        Platform Sistem Pendukung Keputusan (SPK) Pemilihan Facial Wash untuk Kulit Berminyak menggunakan metode
                        <strong>Analytical Hierarchy Process (AHP)</strong> dan <strong>Simple Additive Weighting (SAW)</strong> — Final Project SPK Kelompok 9.
                    </p>
                </div>

                <div class="md:col-span-3 space-y-2.5">
                    <h3 class="text-sm font-semibold text-deep-plum font-sans uppercase tracking-wider">Eksplorasi</h3>
                    <ul class="space-y-2 text-sm text-berry-text">
                        <li><a href="{{ route('home') }}" class="hover:text-signature-pink transition">Beranda</a></li>
                        <li><a href="{{ route('discover') }}" class="hover:text-signature-pink transition">Katalog 30 Facial Wash</a></li>
                        <li><a href="{{ route('brands.index') }}" class="hover:text-signature-pink transition">Daftar 29 Brand</a></li>
                        <li><a href="{{ route('find-my-match') }}" class="hover:text-signature-pink transition">Find My Match (Konsultasi AHP)</a></li>
                        <li><a href="{{ route('about') }}" class="hover:text-signature-pink transition">Tentang Metode AHP–SAW</a></li>
                    </ul>
                </div>

                <div class="md:col-span-4 space-y-2.5">
                    <h3 class="text-sm font-semibold text-deep-plum font-sans uppercase tracking-wider">Catatan Metodologi &amp; Medis</h3>
                    <div class="p-3.5 rounded-2xl bg-white/85 border border-soft-border text-xs text-berry-text leading-relaxed space-y-1.5">
                        <p>
                            <strong>Bukan Diagnosis Dermatologis:</strong> Skor SAW adalah nilai preferensi relatif berdasarkan model keputusan dan bobot kriteria, bukan jaminan kecocokan medis.
                        </p>
                        <p>
                            <strong>Bukan Toko Online:</strong> Aplikasi ini murni SPK akademik tanpa transaksi e-commerce atau ulasan fiktif.
                        </p>
                    </div>
                </div>
            </div>

            <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-berry-text">
                <p>&copy; {{ date('Y') }} Cloudie Glow — Kelompok 9 Sistem Pendukung Keputusan.</p>
                <p class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white border border-soft-border">
                    <span class="w-2 h-2 rounded-full bg-signature-pink"></span>
                    <span>Dataset Aktif: <strong>{{ \App\Models\DatasetVersion::current()?->version_code ?? 'DS-2026-V1-BASELINE' }}</strong></span>
                </p>
            </div>
        </div>
    </footer>

</body>
</html>
