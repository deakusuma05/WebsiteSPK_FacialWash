<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Cloudie Glow — Your Skin, Your Priorities, Your Glow.')</title>
    <meta name="description" content="Rekomendasi pemilihan facial wash untuk kulit berminyak menggunakan metode AHP dan SAW.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="cloudie-public min-h-screen flex flex-col text-deep-plum selection:bg-blush-pink selection:text-deep-plum">
    @php
        $notice = $errors->first() ?: session('warning') ?: session('error');
    @endphp
    <dialog aria-labelledby="notice-title" aria-describedby="notice-body"
            class="m-auto w-[min(92vw,26rem)] rounded-3xl bg-white p-6 text-deep-plum shadow-2xl backdrop:bg-deep-plum/40 backdrop:backdrop-blur-sm"
            x-data="{ message: @js($notice) }"
            x-init="if (message) $el.showModal()"
            @consultation-warning.window="message = $event.detail; $el.showModal()">
        <div class="mb-4 flex items-center gap-3">
            <span class="rounded-2xl bg-amber-50 p-3 text-amber-800"><i data-lucide="triangle-alert"></i></span>
            <h2 id="notice-title" class="font-editorial text-2xl font-bold">Perlu diperiksa</h2>
        </div>
        <p id="notice-body" class="text-sm leading-relaxed text-berry-text" x-text="message"></p>
        <form method="dialog" class="mt-6">
            <button autofocus class="w-full rounded-full bg-deep-plum py-3 text-sm font-bold text-white cursor-pointer">Mengerti</button>
        </form>
    </dialog>

    {{-- 1. Blush Pink + Soft Blue Announcement Strip --}}
    <div class="bg-gradient-to-r from-[#F8C8DC] via-[#F2D9F3] to-[#C5E3FA] border-b border-[#DEC8DF] text-deep-plum text-xs sm:text-[13px] py-2.5 px-4">
        <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-center gap-x-3 gap-y-1 text-center font-semibold">
            <span class="inline-flex items-center gap-1.5">
                <i data-lucide="sparkles" class="w-3.5 h-3.5 text-berry-text"></i>
                <span><strong>Cloudie Glow</strong> • Panduan Memilih Facial Wash Kulit Berminyak</span>
            </span>
            <span class="hidden sm:inline text-berry-text/70">•</span>
            <span class="text-[#255075]">Perhitungan Metode <strong>AHP &amp; SAW</strong></span>
        </div>
    </div>

    {{-- 2. Sticky Pure-White Beauty Editorial Navbar --}}
    <header x-data="{ mobileOpen: false }" class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-[#E2D2E5] shadow-[0_6px_24px_-10px_rgba(56,45,57,0.12)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between gap-4 h-20">
                {{-- Brand Logo --}}
                <a href="{{ route('home') }}" class="flex items-center gap-3 group shrink-0">
                    <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-blush-pink via-pink-mist to-dreamy-blue border border-white shadow-sm flex items-center justify-center transition-transform duration-300 group-hover:scale-105">
                        <svg class="w-7 h-7" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path d="M11.5 26.5H25C28.0376 26.5 30.5 24.0376 30.5 21C30.5 18.1872 28.3859 15.8686 25.6579 15.539C24.8495 11.8054 21.5262 9 17.5 9C12.8056 9 9 12.8056 9 17.5C9 17.8124 9.01684 18.121 9.04966 18.4247C6.99375 19.2089 5.5 21.1924 5.5 23.5C5.5 25.1569 6.84315 26.5 8.5 26.5H11.5Z" fill="white" stroke="#E879AE" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M27.5 7.5L28.3 9.7L30.5 10.5L28.3 11.3L27.5 13.5L26.7 11.3L24.5 10.5L26.7 9.7L27.5 7.5Z" fill="#E879AE"/>
                        </svg>
                    </div>
                    <div>
                        <span class="font-editorial text-xl sm:text-2xl font-bold tracking-tight text-deep-plum block leading-none">
                            Cloudie <span class="text-signature-pink italic font-semibold">Glow</span>
                        </span>
                        <span class="text-[11px] text-berry-text tracking-wide block mt-0.5">SPK Pemilihan Facial Wash</span>
                    </div>
                </a>

                {{-- 3. Search Bar (Desktop) --}}
                <form action="{{ route('discover') }}" method="GET" class="hidden md:flex flex-1 max-w-xs xl:max-w-sm mx-3">
                    <label for="navbar-search" class="sr-only">Cari produk facial wash atau brand</label>
                    <div class="relative w-full">
                        <i data-lucide="search" class="w-4 h-4 text-berry-text/70 absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input
                            id="navbar-search"
                            type="search"
                            name="q"
                            value="{{ request('q') }}"
                            placeholder="Cari nama produk atau brand..."
                            class="w-full pl-11 pr-4 py-2 rounded-full bg-pink-mist/70 border border-soft-border text-sm text-deep-plum placeholder:text-berry-text/60 focus:bg-white focus:border-signature-pink transition"
                        >
                    </div>
                </form>

                {{-- 4. Navigation Links --}}
                <nav class="hidden lg:flex items-center gap-1" aria-label="Navigasi Utama">
                    @php
                        $navItems = [
                            ['label' => 'Home', 'route' => 'home'],
                            ['label' => 'Discover', 'route' => 'discover'],
                            ['label' => 'Rekomendasi', 'route' => 'recommendations.general'],
                            ['label' => 'Bandingkan', 'route' => 'products.compare'],
                            ['label' => 'About', 'route' => 'about'],
                        ];
                    @endphp
                    @foreach ($navItems as $item)
                        @php $active = request()->routeIs($item['route']); @endphp
                        <a href="{{ route($item['route']) }}"
                           class="px-3 py-2 rounded-full text-[13px] font-medium transition {{ $active ? 'bg-pink-mist text-signature-pink font-bold' : 'text-berry-text hover:text-deep-plum hover:bg-pink-mist/60' }}">
                            {{ $item['label'] }}
                        </a>
                    @endforeach

                    <a href="{{ route('find-my-match') }}"
                       class="ml-1.5 inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-[13px] font-bold text-white bg-signature-pink hover:bg-[#d9629b] shadow-sm transition">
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
                    <a href="{{ route('discover') }}" class="px-3.5 py-2 rounded-xl text-sm font-medium hover:bg-pink-mist">Discover (Katalog)</a>
                    <a href="{{ route('recommendations.general') }}" class="px-3.5 py-2 rounded-xl text-sm font-medium hover:bg-pink-mist">Rekomendasi Umum</a>
                    <a href="{{ route('products.compare') }}" class="px-3.5 py-2 rounded-xl text-sm font-medium hover:bg-pink-mist">Bandingkan Produk</a>
                    <a href="{{ route('about') }}" class="px-3.5 py-2 rounded-xl text-sm font-medium hover:bg-pink-mist">Tentang Metode</a>
                    <a href="{{ route('faq') }}" class="px-3.5 py-2 rounded-xl text-sm font-medium hover:bg-pink-mist">FAQ</a>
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
        @if (request()->is('about', 'products/*', 'recommendations/general', 'saw-calculations') && ! \App\Models\Respondent::hasConfirmedRevision())
            <aside role="note" class="bg-amber-50 text-amber-900 text-center text-sm px-4 py-3">
                N2 revisi dan gabungan AIJ adalah simulasi akademik, bukan hasil wawancara terkonfirmasi.
            </aside>
        @endif
        @yield('content')
    </main>

    {{-- 16. Dreamy Beauty Editorial Footer --}}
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
                        Aplikasi Sistem Pendukung Keputusan pemilihan facial wash untuk kulit berminyak menggunakan metode
                        <strong>Analytical Hierarchy Process (AHP)</strong> dan <strong>Simple Additive Weighting (SAW)</strong> oleh Kelompok 9.
                    </p>
                </div>

                <div class="md:col-span-3 space-y-2.5">
                    <h3 class="text-sm font-semibold text-deep-plum font-sans uppercase tracking-wider">Menu Utama</h3>
                    <ul class="space-y-2 text-sm text-berry-text">
                        <li><a href="{{ route('home') }}" class="hover:text-signature-pink transition">Beranda</a></li>
                        <li><a href="{{ route('discover') }}" class="hover:text-signature-pink transition">Katalog Facial Wash</a></li>
                        <li><a href="{{ route('recommendations.general') }}" class="hover:text-signature-pink transition">Rekomendasi Umum</a></li>
                        <li><a href="{{ route('products.compare') }}" class="hover:text-signature-pink transition">Bandingkan Produk</a></li>
                        <li><a href="{{ route('find-my-match') }}" class="hover:text-signature-pink transition">Find My Match</a></li>
                        <li><a href="{{ route('faq') }}" class="hover:text-signature-pink transition">Tanya Jawab (FAQ)</a></li>
                    </ul>
                </div>

                <div class="md:col-span-4 space-y-3">
                    <h3 class="text-sm font-semibold text-deep-plum font-sans uppercase tracking-wider">Informasi Penggunaan</h3>
                    <div class="p-3.5 rounded-2xl bg-white/90 border border-soft-border text-xs text-berry-text leading-relaxed space-y-1.5">
                        <p>
                            <strong>Catatan Penggunaan:</strong> Skor yang ditampilkan merupakan urutan kecocokan berdasarkan kriteria penilaian, bukan pengganti konsultasi dokter kulit.
                        </p>
                        <p>
                            <strong>Transparansi Perhitungan:</strong> Rincian rumus dan matriks bisa dilihat pada halaman
                            <a href="{{ route('about') }}" class="text-[#255075] font-semibold underline">Metode AHP</a> &amp;
                            <a href="{{ route('saw.calculations') }}" class="text-[#255075] font-semibold underline">Tabel SAW</a>.
                        </p>
                    </div>
                    <div class="text-xs">
                        <a href="{{ route('admin.login') }}" class="text-berry-text hover:text-signature-pink font-semibold">
                            Masuk Panel Admin →
                        </a>
                    </div>
                </div>
            </div>

            <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-berry-text">
                <p>&copy; {{ date('Y') }} Cloudie Glow — Kelompok 9 Sistem Pendukung Keputusan.</p>
                <p class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white border border-soft-border">
                    <span class="w-2 h-2 rounded-full bg-signature-pink"></span>
                    <span>Versi Data: <strong>{{ \App\Models\DatasetVersion::current()?->version_code ?? 'DS-2026-V1-BASELINE' }}</strong></span>
                </p>
            </div>
        </div>
    </footer>

</body>
</html>
