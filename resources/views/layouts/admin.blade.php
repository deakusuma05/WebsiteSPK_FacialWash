<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Panel — Cloudie Glow SPK')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="{
        sidebarOpen: false,
        confirmModal: { open: false, message: '', targetForm: null },
        askConfirm(event, msg) {
            event.preventDefault();
            this.confirmModal.message = msg;
            this.confirmModal.targetForm = event.target.closest('form');
            this.confirmModal.open = true;
        },
        proceedConfirm() {
            if (this.confirmModal.targetForm) {
                this.confirmModal.targetForm.dataset.confirmed = '1';
                this.confirmModal.targetForm.submit();
            }
            this.confirmModal.open = false;
        }
    }"
    class="min-h-screen bg-[#F7F3F8] text-deep-plum font-sans antialiased">

    <div class="min-h-screen flex">
        {{-- Mobile Sidebar Backdrop --}}
        <div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false" style="display: none;"
             class="fixed inset-0 z-40 bg-deep-plum/35 backdrop-blur-xs lg:hidden"></div>

        {{-- Sidebar Navigation (22 Structured Admin Modules) --}}
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed lg:static inset-y-0 left-0 z-50 w-72 bg-white border-r border-[#E4D3E2] flex flex-col transition-transform duration-200 shrink-0">

            {{-- Brand Header --}}
            <div class="h-16 px-5 border-b border-[#E4D3E2] flex items-center justify-between bg-gradient-to-r from-[#FFF2F8] to-[#EEF7FE]">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-xl bg-signature-pink text-white flex items-center justify-center font-editorial font-bold text-base shadow-xs">
                        C
                    </span>
                    <div>
                        <span class="font-editorial text-lg font-bold text-deep-plum leading-none block">
                            Cloudie <span class="text-signature-pink italic">Admin</span>
                        </span>
                        <span class="text-[10px] font-semibold text-[#255075] block mt-0.5">SPK AHP &amp; SAW Engine</span>
                    </div>
                </a>
                <button type="button" @click="sidebarOpen = false" class="lg:hidden p-1.5 rounded-lg text-berry-text hover:bg-pink-mist" aria-label="Tutup sidebar">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            {{-- Scrollable Menu Groups --}}
            <nav class="flex-1 overflow-y-auto px-3.5 py-4 space-y-5 text-[13px]" aria-label="Navigasi Administrator">
                {{-- Group 1: Ringkasan & Tata Kelola --}}
                <div>
                    <p class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-wider text-berry-text/80">Ringkasan &amp; Publikasi</p>
                    <div class="space-y-0.5">
                        <a href="{{ route('admin.dashboard') }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('admin.dashboard') ? 'bg-signature-pink text-white font-semibold shadow-2xs' : 'text-deep-plum hover:bg-[#FFF2F8]' }}">
                            <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                            <span>1. Dashboard</span>
                        </a>
                        <a href="{{ route('admin.publication.index') }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('admin.publication.*') ? 'bg-signature-pink text-white font-semibold shadow-2xs' : 'text-deep-plum hover:bg-[#FFF2F8]' }}">
                            <i data-lucide="shield-check" class="w-4 h-4"></i>
                            <span>22. Pengaturan &amp; Publikasi</span>
                        </a>
                    </div>
                </div>

                {{-- Group 2: Master Data & Sumber --}}
                <div>
                    <p class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-wider text-berry-text/80">Master Data &amp; Sumber</p>
                    <div class="space-y-0.5">
                        <a href="{{ route('admin.products.index') }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('admin.products.*') ? 'bg-signature-pink text-white font-semibold' : 'text-deep-plum hover:bg-[#FFF2F8]' }}">
                            <i data-lucide="package" class="w-4 h-4"></i>
                            <span>2. Master Produk</span>
                        </a>
                        <a href="{{ route('admin.brands.index') }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('admin.brands.*') ? 'bg-signature-pink text-white font-semibold' : 'text-deep-plum hover:bg-[#FFF2F8]' }}">
                            <i data-lucide="award" class="w-4 h-4"></i>
                            <span>3. Master Brand</span>
                        </a>
                        <a href="{{ route('admin.criteria.index') }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('admin.criteria.*') ? 'bg-signature-pink text-white font-semibold' : 'text-deep-plum hover:bg-[#FFF2F8]' }}">
                            <i data-lucide="sliders-horizontal" class="w-4 h-4"></i>
                            <span>4–5. Kriteria &amp; Rubrik</span>
                        </a>
                        <a href="{{ route('admin.respondents.index') }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('admin.respondents.*') ? 'bg-signature-pink text-white font-semibold' : 'text-deep-plum hover:bg-[#FFF2F8]' }}">
                            <i data-lucide="users" class="w-4 h-4"></i>
                            <span>6. Data Narasumber</span>
                        </a>
                        <a href="{{ route('admin.data-sources.index') }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('admin.data-sources.*') ? 'bg-signature-pink text-white font-semibold' : 'text-deep-plum hover:bg-[#FFF2F8]' }}">
                            <i data-lucide="file-check-2" class="w-4 h-4"></i>
                            <span>7. Bukti Sumber Data</span>
                        </a>
                        <a href="{{ route('admin.decision-matrix.index') }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('admin.decision-matrix.*') ? 'bg-signature-pink text-white font-semibold' : 'text-deep-plum hover:bg-[#FFF2F8]' }}">
                            <i data-lucide="grid-3x3" class="w-4 h-4"></i>
                            <span>8. Matriks Keputusan</span>
                        </a>
                    </div>
                </div>

                {{-- Group 3: Pembobotan AHP & Agregasi AIJ --}}
                <div>
                    <p class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-wider text-[#255075]">Pembobotan AHP &amp; AIJ</p>
                    <div class="space-y-0.5">
                        <a href="{{ route('admin.ahp.show', 'AHP-N1-ORIGINAL') }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-xl font-medium transition {{ request()->fullUrlIs('*ahp/AHP-N1-ORIGINAL*') ? 'bg-[#255075] text-white font-semibold' : 'text-deep-plum hover:bg-[#EEF7FE]' }}">
                            <i data-lucide="scale" class="w-4 h-4"></i>
                            <span>9. Perbandingan AHP N1</span>
                        </a>
                        <a href="{{ route('admin.ahp.show', 'AHP-N2-REVISED') }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-xl font-medium transition {{ request()->fullUrlIs('*ahp/AHP-N2*') ? 'bg-[#255075] text-white font-semibold' : 'text-deep-plum hover:bg-[#EEF7FE]' }}">
                            <i data-lucide="scale" class="w-4 h-4"></i>
                            <span>10. Perbandingan AHP N2</span>
                        </a>
                        <a href="{{ route('admin.ahp.show', 'AHP-AIJ-COMBINED-SIM') }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-xl font-medium transition {{ request()->fullUrlIs('*ahp/AHP-AIJ-COMBINED-SIM*') ? 'bg-[#255075] text-white font-semibold' : 'text-deep-plum hover:bg-[#EEF7FE]' }}">
                            <i data-lucide="git-merge" class="w-4 h-4"></i>
                            <span>11. AHP Gabungan (AIJ)</span>
                        </a>
                    </div>
                </div>

                {{-- Group 4: Perhitungan SAW, Ranking & Evaluasi --}}
                <div>
                    <p class="px-3 mb-1.5 text-[10px] font-bold uppercase tracking-wider text-berry-text/80">SAW, Ranking &amp; Evaluasi</p>
                    <div class="space-y-0.5">
                        <a href="{{ route('admin.saw.index') }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('admin.saw.*') ? 'bg-signature-pink text-white font-semibold' : 'text-deep-plum hover:bg-[#FFF2F8]' }}">
                            <i data-lucide="calculator" class="w-4 h-4"></i>
                            <span>12. Perhitungan SAW</span>
                        </a>
                        <a href="{{ route('admin.rankings.show', 'SAW-N1-BASELINE') }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-xl font-medium transition {{ request()->fullUrlIs('*rankings/SAW-N1-BASELINE*') ? 'bg-signature-pink text-white font-semibold' : 'text-deep-plum hover:bg-[#FFF2F8]' }}">
                            <i data-lucide="trophy" class="w-4 h-4"></i>
                            <span>13. Ranking N1</span>
                        </a>
                        <a href="{{ route('admin.rankings.show', 'SAW-N2-BASELINE') }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-xl font-medium transition {{ request()->fullUrlIs('*rankings/SAW-N2-BASELINE*') ? 'bg-signature-pink text-white font-semibold' : 'text-deep-plum hover:bg-[#FFF2F8]' }}">
                            <i data-lucide="trophy" class="w-4 h-4"></i>
                            <span>14. Ranking N2</span>
                        </a>
                        <a href="{{ route('admin.rankings.show', 'SAW-AIJ-COMBINED-SIM') }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-xl font-medium transition {{ request()->fullUrlIs('*rankings/SAW-AIJ-COMBINED-SIM*') ? 'bg-signature-pink text-white font-semibold' : 'text-deep-plum hover:bg-[#FFF2F8]' }}">
                            <i data-lucide="crown" class="w-4 h-4"></i>
                            <span>15. Ranking Gabungan</span>
                        </a>
                        <a href="{{ route('admin.rankings.comparison') }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('admin.rankings.comparison') ? 'bg-signature-pink text-white font-semibold' : 'text-deep-plum hover:bg-[#FFF2F8]' }}">
                            <i data-lucide="columns-3" class="w-4 h-4"></i>
                            <span>16. Perbandingan Ranking</span>
                        </a>
                        <a href="{{ route('admin.analysis.index') }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('admin.analysis.*') ? 'bg-signature-pink text-white font-semibold' : 'text-deep-plum hover:bg-[#FFF2F8]' }}">
                            <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
                            <span>17–19. Kontribusi &amp; Sensitivitas</span>
                        </a>
                        <a href="{{ route('admin.history.index') }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('admin.history.*') ? 'bg-signature-pink text-white font-semibold' : 'text-deep-plum hover:bg-[#FFF2F8]' }}">
                            <i data-lucide="history" class="w-4 h-4"></i>
                            <span>20. Riwayat Perhitungan</span>
                        </a>
                        <a href="{{ route('admin.import-export.index') }}"
                           class="flex items-center gap-2.5 px-3 py-2 rounded-xl font-medium transition {{ request()->routeIs('admin.import-export.*') ? 'bg-signature-pink text-white font-semibold' : 'text-deep-plum hover:bg-[#FFF2F8]' }}">
                            <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                            <span>21. Import / Export Data</span>
                        </a>
                    </div>
                </div>
            </nav>

            {{-- Footer User Card --}}
            <div class="p-4 border-t border-[#E4D3E2] bg-[#FCFAFE] space-y-2.5">
                <div class="flex items-center justify-between text-xs">
                    <div class="truncate">
                        <p class="font-bold text-deep-plum truncate">{{ auth()->user()?->name ?? 'Admin' }}</p>
                        <p class="text-berry-text truncate">{{ auth()->user()?->email }}</p>
                    </div>
                    <span class="px-2 py-0.5 rounded-full bg-[#FCE8F2] text-signature-pink font-bold text-[10px] uppercase">Admin</span>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('home') }}" target="_blank"
                       class="flex-1 text-center px-3 py-1.5 rounded-xl bg-white border border-[#D8CBE2] text-xs font-semibold text-deep-plum hover:border-signature-pink transition">
                        Lihat Website
                    </a>
                    <form action="{{ route('admin.logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-[#EEF7FE] border border-[#C5E3FA] text-xs font-semibold text-[#255075] hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200 transition">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- Main Content Column --}}
        <div class="flex-1 flex flex-col min-w-0">
            {{-- Top Bar --}}
            <header class="h-16 bg-white border-b border-[#E4D3E2] px-4 sm:px-8 flex items-center justify-between gap-4 sticky top-0 z-30">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" @click="sidebarOpen = true" class="lg:hidden p-2 rounded-xl border border-soft-border bg-pink-mist/50" aria-label="Buka navigasi admin">
                        <i data-lucide="menu" class="w-5 h-5"></i>
                    </button>
                    <div class="truncate">
                        <h1 class="font-editorial text-lg sm:text-xl font-bold text-deep-plum truncate">
                            @yield('heading', 'Dashboard Administrator')
                        </h1>
                    </div>
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    <span class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#EEF7FE] border border-[#C5E3FA] text-xs font-semibold text-[#255075]">
                        <span class="w-2 h-2 rounded-full bg-signature-pink"></span>
                        <span>Dataset: {{ \App\Models\DatasetVersion::current()?->version_code ?? '-' }}</span>
                    </span>
                    <form action="{{ route('admin.recalculate-all') }}" method="POST" data-loading-form>
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-signature-pink text-white text-xs font-bold hover:bg-[#d9629b] transition shadow-2xs">
                            <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                            <span data-submit-label>Hitung Ulang Semua</span>
                        </button>
                    </form>
                </div>
            </header>

            {{-- Flash Status & Validation Error Banners --}}
            <div class="px-4 sm:px-8 pt-6 space-y-3">
                @if (session('status'))
                    <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm font-medium flex items-start gap-3">
                        <i data-lucide="check-circle-2" class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5"></i>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-sm space-y-1">
                        <p class="font-bold flex items-center gap-2">
                            <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600"></i>
                            <span>Terdapat kesalahan validasi:</span>
                        </p>
                        <ul class="list-disc list-inside text-xs space-y-0.5 pl-1">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            {{-- Page Body --}}
            <main class="flex-1 px-4 sm:px-8 py-6">
                @yield('content')
            </main>
        </div>
    </div>

    {{-- Reusable Confirmation Dialog Modal --}}
    <div x-show="confirmModal.open" x-transition.opacity style="display: none;"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-deep-plum/45 backdrop-blur-xs"
         role="dialog" aria-modal="true" aria-labelledby="confirm-dialog-title">
        <div @click.outside="confirmModal.open = false" class="bg-white rounded-[24px] border-2 border-[#E4D3E2] shadow-xl max-w-md w-full p-6 space-y-4">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-2xl bg-[#FCE8F2] text-signature-pink flex items-center justify-center shrink-0">
                    <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                </span>
                <h2 id="confirm-dialog-title" class="font-editorial text-xl font-bold text-deep-plum">Konfirmasi Tindakan</h2>
            </div>
            <p class="text-sm text-berry-text leading-relaxed" x-text="confirmModal.message"></p>
            <div class="flex items-center justify-end gap-2.5 pt-2">
                <button type="button" @click="confirmModal.open = false"
                        class="px-4 py-2 rounded-full bg-gray-100 text-deep-plum text-xs font-bold hover:bg-gray-200 transition">
                    Batal
                </button>
                <button type="button" @click="proceedConfirm()"
                        class="px-5 py-2 rounded-full bg-signature-pink text-white text-xs font-bold hover:bg-[#d9629b] transition">
                    Ya, Lanjutkan
                </button>
            </div>
        </div>
    </div>

    {{-- Global Form Loading State Script --}}
    <script>
        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (form.dataset.confirm && form.dataset.confirmed !== '1') {
                return;
            }
            const btn = form.querySelector('button[type="submit"]');
            if (btn && !btn.disabled) {
                btn.disabled = true;
                btn.classList.add('opacity-70', 'cursor-wait');
                const lbl = btn.querySelector('[data-submit-label]');
                if (lbl) {
                    lbl.textContent = form.dataset.loadingText || 'Memproses...';
                }
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
