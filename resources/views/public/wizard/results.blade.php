@extends('layouts.app')

@section('title', 'Hasil Rekomendasi Personal — Find My Match | Cloudie Glow')

@section('content')
    @php
        $personalWeights = $snap['weights'] ?? [];
        $activeFilters = $snap['active_filters'] ?? [];
        $priceNotice = $activeFilters['price_filter_notice'] ?? null;
        $hasActiveFilter = ! empty($activeFilters['skin_filter']) || ! empty($selectedBrands) || ! empty($preference?->budget_max_per_100ml);
        $evaluatedCount = (int) ($snap['evaluated_product_count'] ?? count($snap['rankings'] ?? []));

        $maxWeight = $personalWeights ? max($personalWeights) : 0;
        $leaders = array_keys(array_filter($personalWeights, fn ($w) => abs($w - $maxWeight) < 1e-9));
        $leaderNames = $criteria->whereIn('code', $leaders)->pluck('name')->join(', ', ' dan ');

        $top1 = $visibleRankings[0] ?? null;
        $top3 = array_slice($visibleRankings, 0, 3);
        $topCompareCodes = array_slice(array_column($visibleRankings, 'code'), 0, 3);

        $skinLabel = match ($preference?->skin_type) {
            'oily' => 'Kulit Berminyak',
            'combination_oily' => 'Kombinasi Cenderung Berminyak',
            'other' => 'Jenis Kulit Lainnya',
            'unknown' => 'Belum Yakin',
            default => 'Kulit Berminyak',
        };

        $budgetFilterLabel = match ((int) ($preference?->budget_max_per_100ml ?? 0)) {
            25000 => 'Rentang Harga: Di bawah Rp25.000 / 100 ml (H1 • Skor C2 = 1)',
            50000 => 'Rentang Harga: s.d. Rp49.999 / 100 ml (H1–H2 • Skor C2 ≤ 2)',
            75000 => 'Rentang Harga: s.d. Rp74.999 / 100 ml (H1–H3 • Skor C2 ≤ 3)',
            100000 => 'Rentang Harga: s.d. Rp99.999 / 100 ml (H1–H4 • Skor C2 ≤ 4)',
            default => null,
        };

        $c2CategoryMap = [
            1 => 'H1 • Di bawah Rp25.000 / 100 ml (Sangat murah)',
            2 => 'H2 • Rp25.000 – Rp49.999 / 100 ml (Murah)',
            3 => 'H3 • Rp50.000 – Rp74.999 / 100 ml (Sedang)',
            4 => 'H4 • Rp75.000 – Rp99.999 / 100 ml (Mahal)',
            5 => 'H5 • Rp100.000 ke atas / 100 ml (Sangat mahal)',
        ];
    @endphp

    {{-- Header & Context Metadata (Section N Required Metadata) --}}
    <section class="bg-cloudie-hero border-b-2 border-[#DECBE2] py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-3.5 py-1 rounded-full bg-signature-pink text-white text-xs font-bold shadow-2xs">
                        Rekomendasi Personal
                    </span>
                    <span class="px-3 py-1 rounded-full bg-white border border-[#C5E3FA] text-xs font-bold text-[#255075]">
                        Dataset: {{ $snap['dataset_version']['version_code'] ?? ($consumerSession->datasetVersion?->version_code ?? 'DS-2026-V1-BASELINE') }}
                    </span>
                    <span class="px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-xs font-bold text-emerald-700">
                        AHP Konsisten (CR = {{ number_format((float) $ahpSession->cr, 4, ',', '.') }})
                    </span>
                </div>

                <div class="w-full sm:w-auto grid grid-cols-1 min-[420px]:grid-cols-2 sm:flex sm:flex-wrap items-center gap-2">
                    <a href="{{ route('wizard.calculations', $consumerSession->session_token) }}"
                       class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 sm:py-2 rounded-full bg-white border border-[#C5E3FA] text-[#255075] hover:border-signature-pink hover:text-signature-pink text-xs font-bold transition">
                        <i data-lucide="table-2" class="w-3.5 h-3.5"></i>
                        <span>Lihat Detail Perhitungan</span>
                    </a>
                    <a href="{{ route('wizard.ahp', $consumerSession->session_token) }}"
                       class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 sm:py-2 rounded-full bg-white border border-[#E4D3E2] text-deep-plum hover:border-signature-pink text-xs font-bold transition">
                        <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i>
                        <span>Ubah Jawaban AHP</span>
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-end">
                <div class="lg:col-span-8 space-y-2">
                    <h1 class="font-editorial text-3xl sm:text-4xl font-bold text-deep-plum leading-tight">
                        Urutan <span class="text-signature-pink italic">Facial Wash</span> Terbaik Sesuai Prioritasmu
                    </h1>
                    <p class="text-sm text-berry-text leading-relaxed max-w-3xl">
                        @if ($leaders && count($leaders) === count($personalWeights))
                            Semua kriteria sama penting bagimu, masing-masing dengan bobot <strong>{{ number_format($maxWeight * 100, 2, ',', '.') }}%</strong>.
                        @elseif ($leaders)
                            Prioritas tertinggimu adalah <strong>{{ $leaderNames }}</strong> dengan bobot
                            {{ count($leaders) > 1 ? 'masing-masing' : '' }} {{ number_format($maxWeight * 100, 2, ',', '.') }}%.
                        @endif
                        Berikut adalah hasil pemeringkatan metode SAW untuk profil kebutuhanmu.
                    </p>
                </div>

                <div class="lg:col-span-4 flex lg:justify-end">
                    <form action="{{ route('wizard.start') }}" method="POST" class="w-full sm:w-auto">
                        @csrf
                        <button type="submit"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-3 sm:py-2.5 rounded-full bg-[#255075] hover:bg-[#1c3f5e] text-white text-xs font-bold transition cursor-pointer">
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                            <span>Mulai Konsultasi Baru</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 space-y-10">
        @if (session('status'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm font-semibold flex items-center gap-2.5">
                <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        {{-- Active Scope, Ranking Mode Switcher & Filter Summary Bar --}}
        <div class="cloudie-frame rounded-[26px] p-5 sm:p-6 space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="font-bold text-deep-plum">Cakupan Evaluasi:</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#FCE8F2] text-signature-pink font-bold">
                            Menampilkan {{ count($visibleRankings) }} produk (dari {{ $evaluatedCount }} produk yang dihitung SAW)
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#E3F2FD] text-[#255075] font-semibold">
                            Kondisi Kulit: {{ $skinLabel }} · Filter klaim {{ !empty($activeFilters['skin_filter']) ? 'aktif' : 'nonaktif' }}
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-xs text-berry-text">
                        <span>Filter Aktif:</span>
                        @if (! empty($selectedBrands))
                            <span class="px-2.5 py-0.5 rounded-full bg-pink-mist border border-soft-border text-deep-plum font-semibold">
                                Merek ({{ count($selectedBrands) }}): {{ implode(', ', array_slice($selectedBrands, 0, 5)) }}{{ count($selectedBrands) > 5 ? ', ...' : '' }}
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full bg-white border border-soft-border">Semua Merek</span>
                        @endif

                        @if ($budgetFilterLabel)
                            <span class="px-2.5 py-0.5 rounded-full bg-[#EEF7FE] border border-[#C5E3FA] text-[#255075] font-semibold">
                                {{ $budgetFilterLabel }}
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full bg-white border border-soft-border">Semua Rentang Harga (H1–H5)</span>
                        @endif
                    </div>
                </div>

                {{-- Mode Switcher & Reset Filters --}}
                <div class="flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-2">
                    <form action="{{ route('wizard.filter-mode', $consumerSession->session_token) }}" method="POST" class="w-full sm:w-auto grid grid-cols-2 sm:inline-flex rounded-2xl sm:rounded-full bg-[#F4F9FE] p-1 border border-[#C5E3FA]">
                        @csrf
                        <button type="submit"
                                name="ranking_mode"
                                value="all_products"
                                class="px-3 py-2 sm:px-3.5 sm:py-1.5 rounded-xl sm:rounded-full text-[11px] sm:text-xs font-bold transition cursor-pointer text-center {{ $rankingMode === 'all_products' ? 'bg-signature-pink text-white shadow-2xs' : 'text-[#255075] hover:text-signature-pink' }}">
                            Ranking Seluruh Produk
                        </button>
                        <button type="submit"
                                name="ranking_mode"
                                value="filtered_only"
                                class="px-3 py-2 sm:px-3.5 sm:py-1.5 rounded-xl sm:rounded-full text-[11px] sm:text-xs font-bold transition cursor-pointer text-center {{ $rankingMode === 'filtered_only' ? 'bg-[#255075] text-white shadow-2xs' : 'text-[#255075] hover:text-signature-pink' }}">
                            Ranking Pilihan Saya
                        </button>
                    </form>

                    <div class="flex items-center gap-2">
                        @if ($hasActiveFilter)
                            <form action="{{ route('wizard.filter-mode', $consumerSession->session_token) }}" method="POST" class="flex-1 sm:flex-initial">
                                @csrf
                                <input type="hidden" name="reset_filters" value="1">
                                <button type="submit"
                                        class="w-full inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-full bg-white border border-rose-200 text-rose-700 hover:bg-rose-50 text-xs font-bold transition cursor-pointer">
                                    <i data-lucide="filter-x" class="w-3.5 h-3.5"></i>
                                    <span>Reset Filter</span>
                                </button>
                            </form>
                        @endif

                        <a href="{{ route('wizard.needs', $consumerSession->session_token) }}"
                           class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1 px-3.5 py-2 rounded-full bg-white border border-[#E4D3E2] text-xs font-bold text-berry-text hover:border-signature-pink transition">
                            <span>Atur Filter</span>
                        </a>
                    </div>
                </div>
            </div>

            @if ($priceNotice)
                <div class="p-3 rounded-xl bg-[#F4F9FE] border border-[#C5E3FA] text-xs text-[#255075] flex items-start gap-2">
                    <i data-lucide="info" class="w-4 h-4 shrink-0 mt-0.5"></i>
                    <span>{{ $priceNotice }} Keterjangkauan produk tetap diperhitungkan melalui skor rubrik <strong>Harga (C2)</strong> sesuai bobot AHP pribadimu.</span>
                </div>
            @endif
        </div>

        {{-- Empty State if 0 products match active brand/price filter --}}
        @if (empty($visibleRankings))
            @if (!$errors->any() && !session('warning') && !session('error'))
                <div x-data x-init="$nextTick(() => $dispatch('consultation-warning', 'Belum ada produk yang cocok. Coba ubah filter jenis kulit, merek atau anggaran, atau reset filter tanpa mengulang AHP.'))"></div>
            @endif
            <div class="cloudie-frame-pink rounded-[28px] p-8 sm:p-12 text-center max-w-2xl mx-auto space-y-5">
                <div class="w-14 h-14 rounded-2xl bg-[#FCE8F2] text-signature-pink flex items-center justify-center mx-auto">
                    <i data-lucide="search-x" class="w-7 h-7"></i>
                </div>
                <div class="space-y-2">
                    <h2 class="font-editorial text-2xl font-bold text-deep-plum">
                        Belum Ada Produk yang Cocok dengan Kombinasi Filtermu
                    </h2>
                    <p class="text-xs sm:text-sm text-berry-text leading-relaxed">
                        Bobot AHP pribadimu sudah berhasil disimpan dan konsisten, namun kombinasi filter saat ini menyaring seluruh produk. Kamu bisa mereset filter dalam satu klik untuk melihat peringkat seluruh produk aktif tanpa perlu mengulang kuesioner.
                    </p>
                </div>
                <div class="flex flex-wrap items-center justify-center gap-3">
                    <form action="{{ route('wizard.filter-mode', $consumerSession->session_token) }}" method="POST">
                        @csrf
                        <input type="hidden" name="reset_filters" value="1">
                        <button type="submit"
                                class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-signature-pink hover:bg-[#d9629b] text-white text-xs sm:text-sm font-bold shadow-sm transition cursor-pointer">
                            <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                            <span>Reset Filter &amp; Tampilkan Semua Produk</span>
                        </button>
                    </form>
                    <a href="{{ route('wizard.needs', $consumerSession->session_token) }}"
                       class="inline-flex items-center gap-2 px-5 py-3 rounded-full bg-white border border-[#C5E3FA] text-[#255075] text-xs sm:text-sm font-bold hover:border-signature-pink transition">
                        <span>Sesuaikan Pilihan Merek</span>
                    </a>
                </div>
            </div>
        @else
            {{-- Rank #1 Spotlight + Personal AHP Weights Card --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-stretch">
                {{-- Rank #1 Product Card --}}
                @if ($top1)
                    @php
                        $top1Slug = $productSlugByCode[$top1['code']] ?? null;
                        $top1ImageUrl = $productImageByCode[$top1['code']] ?? null;
                        $genTop1 = $generalRankByCode[$top1['code']] ?? null;
                    @endphp
                    <div class="lg:col-span-7 cloudie-frame-pink rounded-[28px] p-6 sm:p-8 flex flex-col justify-between gap-6">
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full bg-signature-pink text-white text-xs font-bold">
                                    <i data-lucide="crown" class="w-3.5 h-3.5"></i>
                                    <span>Peringkat #{{ $top1['rank_position'] }} Versi Prioritasmu{{ !empty($top1['is_tied']) ? ' (Seri)' : '' }}</span>
                                </span>
                                <span class="px-3 py-1 rounded-full bg-[#E3F2FD] text-[#255075] text-xs font-mono font-bold">
                                    Skor SAW: {{ number_format((float) $top1['preference_score'], 4, ',', '.') }}
                                </span>
                            </div>

                            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                                @if ($top1ImageUrl)
                                    <div class="w-24 h-24 sm:w-28 sm:h-28 shrink-0 rounded-2xl bg-white border border-[#DCEAF8] p-2 flex items-center justify-center overflow-hidden shadow-xs">
                                        <img src="{{ $top1ImageUrl }}" alt="{{ $top1['name'] }}" class="w-full h-full object-contain" loading="lazy">
                                    </div>
                                @endif
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wider text-berry-text">
                                        {{ $top1['brand_name'] ?? 'Brand' }} • Kode {{ $top1['code'] }}
                                    </p>
                                    <h2 class="font-editorial text-2xl sm:text-3xl font-bold text-deep-plum mt-1">
                                        {{ $top1['name'] }}
                                    </h2>
                                </div>
                            </div>

                            <p class="text-xs sm:text-sm text-berry-text leading-relaxed bg-[#FFF6FA] border border-[#F3D2E3] rounded-2xl p-4">
                                {{ $top1['explanation_summary'] }}
                            </p>

                            {{-- Criterion Contribution Breakdown for Rank #1 --}}
                            <div class="space-y-2">
                                <p class="text-xs font-bold text-deep-plum">Rincian Kontribusi Kriteria ($W_j \times R_{ij}$):</p>
                                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                                    @foreach ($criteria as $c)
                                        @php
                                            $cCode = $c->code;
                                            $cContrib = (float) ($top1['contributions'][$cCode] ?? 0);
                                            $cRaw = $top1['raw_scores'][$cCode] ?? '-';
                                        @endphp
                                        <div class="{{ $loop->last ? 'col-span-2 sm:col-span-1' : '' }} p-2.5 rounded-xl bg-white border border-[#E8D7E6] text-center">
                                            <span class="block text-[11px] font-bold text-signature-pink">{{ $cCode }}</span>
                                            <span class="block text-xs font-mono font-bold text-deep-plum mt-0.5">
                                                {{ number_format($cContrib, 4, ',', '.') }}
                                            </span>
                                            <span class="block text-[10px] text-berry-text">Skor: {{ $cRaw }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-soft-border flex flex-wrap items-center justify-between gap-3">
                            @if ($genTop1)
                                <span class="text-xs text-berry-text">
                                    Pada Rekomendasi Umum berada di <strong>Peringkat #{{ $genTop1['rank_position'] }}</strong>
                                    (skor {{ number_format((float) $genTop1['preference_score'], 4, ',', '.') }}).
                                </span>
                            @endif

                            <div class="flex flex-wrap items-center gap-2">
                                @if ($top1Slug)
                                    <a href="{{ route('products.show', $top1Slug) }}"
                                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-signature-pink hover:bg-[#d9629b] text-white text-xs font-bold transition">
                                        <span>Detail Produk</span>
                                        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                    </a>
                                @endif
                                @if (count($topCompareCodes) >= 2)
                                    <a href="{{ route('products.compare', ['codes' => $topCompareCodes]) }}"
                                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#EEF7FE] border border-[#BBDDF8] text-[#255075] hover:bg-[#C5E3FA] text-xs font-bold transition">
                                        <span>Bandingkan Top {{ count($topCompareCodes) }}</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Personal AHP Weights vs General Weights Card --}}
                <div class="lg:col-span-5 cloudie-frame rounded-[28px] p-6 sm:p-7 flex flex-col justify-between gap-5">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <span class="text-xs font-bold uppercase tracking-wider text-[#255075]">Profil Bobot AHP Pribadimu</span>
                                <h2 class="font-editorial text-xl sm:text-2xl font-bold text-deep-plum mt-0.5">
                                    Distribusi Prioritas {{ count($personalWeights) }} Kriteria
                                </h2>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-[#E3F2FD] text-[#255075] text-[11px] font-mono font-bold">
                                CR {{ number_format((float) $ahpSession->cr, 4, ',', '.') }}
                            </span>
                        </div>

                        <div class="space-y-3.5">
                            @foreach ($criteria as $c)
                                @php
                                    $pWeight = (float) ($personalWeights[$c->code] ?? 0);
                                    $gWeight = (float) ($generalWeights[$c->code] ?? 0);
                                    $pPct = min(100, max(2, round($pWeight * 100, 2)));
                                @endphp
                                <div class="space-y-1">
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="font-bold text-deep-plum">
                                            {{ $c->code }} • {{ $c->name }}
                                        </span>
                                        <span class="font-mono font-bold text-signature-pink">
                                            {{ number_format($pWeight * 100, 2, ',', '.') }}%
                                        </span>
                                    </div>
                                    <div class="w-full h-2.5 rounded-full bg-[#EEF5FC] overflow-hidden">
                                        <div class="h-full rounded-full bg-gradient-to-r from-signature-pink to-[#5DA9E9]"
                                             style="width: {{ $pPct }}%"></div>
                                    </div>
                                    @if (! empty($generalWeights))
                                        <div class="flex justify-between text-[11px] text-berry-text">
                                            <span>Atribut: {{ ucfirst($c->attribute) }}</span>
                                            <span>Bobot Umum (Gabungan): {{ number_format($gWeight * 100, 2, ',', '.') }}%</span>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="pt-3 border-t border-soft-border flex items-center justify-between text-xs">
                        <span class="text-berry-text">Total Bobot: <strong>100,00%</strong> ($\sum W_j = 1$)</span>
                        <a href="{{ route('wizard.calculations', $consumerSession->session_token) }}"
                           class="font-bold text-[#255075] hover:text-signature-pink underline">
                            Matriks AHP &amp; SAW Lengkap →
                        </a>
                    </div>
                </div>
            </div>

            {{-- Top 3 Podium Cards --}}
            @if (count($top3) >= 2)
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="font-editorial text-2xl font-bold text-deep-plum">
                            3 Kandidat Teratas untuk Prioritasmu
                        </h2>
                        <a href="{{ route('products.compare', ['codes' => $topCompareCodes]) }}"
                           class="text-xs font-bold text-[#255075] hover:text-signature-pink underline">
                            Bandingkan Ketiganya Berdampingan →
                        </a>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        @foreach ($top3 as $idx => $item)
                            @php
                                $slug = $productSlugByCode[$item['code']] ?? null;
                                $itemImageUrl = $productImageByCode[$item['code']] ?? null;
                                $gRow = $generalRankByCode[$item['code']] ?? null;
                            @endphp
                            <div class="cloudie-card-interactive rounded-[24px] p-5 flex flex-col justify-between gap-4">
                                <div class="space-y-2.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="px-3 py-1 rounded-full text-xs font-bold {{ $idx === 0 ? 'bg-signature-pink text-white' : 'bg-[#E3F2FD] text-[#255075]' }}">
                                            Peringkat #{{ $item['rank_position'] }}{{ !empty($item['is_tied']) ? ' (Seri)' : '' }}
                                        </span>
                                        <span class="text-xs font-mono font-bold text-deep-plum">
                                            {{ number_format((float) $item['preference_score'], 4, ',', '.') }}
                                        </span>
                                    </div>
                                    @if ($itemImageUrl)
                                        <div class="aspect-square max-h-40 w-full rounded-2xl bg-white border border-[#DCEAF8] p-2.5 flex items-center justify-center overflow-hidden">
                                            <img src="{{ $itemImageUrl }}" alt="{{ $item['name'] }}" class="w-full h-full object-contain" loading="lazy">
                                        </div>
                                    @endif
                                    <div>
                                        <span class="text-[11px] font-bold uppercase tracking-wider text-berry-text">
                                            {{ $item['brand_name'] }} • {{ $item['code'] }}
                                        </span>
                                        <h3 class="font-sans text-base font-bold text-deep-plum leading-snug mt-0.5">
                                            {{ $item['name'] }}
                                        </h3>
                                    </div>
                                    <p class="text-xs text-berry-text leading-relaxed">
                                        {{ $item['explanation_summary'] }}
                                    </p>
                                </div>

                                <div class="pt-3 border-t border-soft-border flex items-center justify-between text-xs">
                                    @if ($gRow)
                                        <span class="text-berry-text">Rank Umum: <strong>#{{ $gRow['rank_position'] }}</strong></span>
                                    @else
                                        <span></span>
                                    @endif
                                    @if ($slug)
                                        <a href="{{ route('products.show', $slug) }}"
                                           class="font-bold text-signature-pink hover:underline">
                                            Lihat Detail →
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Full Personal Ranking Table + Side-by-Side Comparison against General Recommendation --}}
            <div class="cloudie-frame rounded-[28px] p-6 sm:p-8 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-[#255075]">Tabel Pemeringkatan Lengkap</span>
                        <h2 class="font-editorial text-2xl font-bold text-deep-plum mt-0.5">
                            Daftar Peringkat Personal vs Rekomendasi Umum
                        </h2>
                    </div>
                    <span class="text-xs text-berry-text">
                        Aturan seri: <em>Competition Ranking</em> (1, 2, 2, 4)
                    </span>
                </div>

                <p class="sm:hidden text-[11px] text-berry-text flex items-center gap-1.5">
                    <i data-lucide="move-horizontal" class="w-3.5 h-3.5 text-[#255075]"></i>
                    <span>Geser tabel ke samping untuk melihat seluruh kolom peringkat.</span>
                </p>

                <div class="overflow-x-auto rounded-2xl border border-[#DCE8F5]">
                    <table class="min-w-[680px] w-full text-xs sm:text-sm text-left bg-white">
                        <thead class="bg-[#EEF7FE] text-[#255075] font-bold">
                            <tr>
                                <th class="px-4 py-3">Rank Personal</th>
                                <th class="px-4 py-3">Kode</th>
                                <th class="px-4 py-3">Produk &amp; Brand</th>
                                <th class="px-4 py-3 text-right">Skor Personal ($V_i$)</th>
                                @if (! empty($generalRankByCode))
                                    <th class="px-4 py-3 text-center">Rank Umum</th>
                                    <th class="px-4 py-3 text-center">Selisih Posisi</th>
                                @endif
                                <th class="px-4 py-3">Ringkasan Keunggulan Kriteria</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-soft-border">
                            @foreach ($visibleRankings as $row)
                                @php
                                    $slug = $productSlugByCode[$row['code']] ?? null;
                                    $gRow = $generalRankByCode[$row['code']] ?? null;
                                    $rankDiff = $gRow ? ((int) $gRow['rank_position'] - (int) $row['rank_position']) : null;
                                @endphp
                                <tr class="hover:bg-pink-mist/25 transition">
                                    <td class="px-4 py-3 font-bold whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs {{ $row['rank_position'] <= 3 ? 'bg-[#FCE8F2] text-signature-pink' : 'bg-[#F4F9FE] text-[#255075]' }}">
                                            #{{ $row['rank_position'] }}
                                            @if (! empty($row['is_tied']))
                                                <span class="text-[10px] font-semibold">(Seri)</span>
                                            @endif
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 font-mono font-bold text-deep-plum">{{ $row['code'] }}</td>
                                    <td class="px-4 py-3">
                                        @if ($slug)
                                            <a href="{{ route('products.show', $slug) }}" class="font-bold text-deep-plum hover:text-signature-pink transition block">
                                                {{ $row['name'] }}
                                            </a>
                                        @else
                                            <span class="font-bold text-deep-plum block">{{ $row['name'] }}</span>
                                        @endif
                                        @php $rowC2 = (int) round((float) ($row['raw_scores']['C2'] ?? 0)); @endphp
                                        <span class="text-xs text-berry-text block">
                                            {{ $row['brand_name'] }}
                                            @if (isset($c2CategoryMap[$rowC2]))
                                                • <span class="text-[#255075] font-medium">{{ $c2CategoryMap[$rowC2] }}</span>
                                            @endif
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono font-bold text-signature-pink">
                                        {{ number_format((float) $row['preference_score'], 6, ',', '.') }}
                                    </td>
                                    @if (! empty($generalRankByCode))
                                        <td class="px-4 py-3 text-center font-mono text-berry-text">
                                            {{ $gRow ? '#' . $gRow['rank_position'] : '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-center whitespace-nowrap">
                                            @if ($rankDiff === null)
                                                <span class="text-berry-text">-</span>
                                            @elseif ($rankDiff > 0)
                                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold">
                                                    ↑ Naik {{ $rankDiff }}
                                                </span>
                                            @elseif ($rankDiff < 0)
                                                <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 text-xs font-semibold">
                                                    ↓ Turun {{ abs($rankDiff) }}
                                                </span>
                                            @else
                                                <span class="text-xs text-berry-text font-medium">Tetap</span>
                                            @endif
                                        </td>
                                    @endif
                                    <td class="px-4 py-3 text-xs text-berry-text max-w-sm">
                                        {{ $row['explanation_summary'] }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- Non-Medical & Transparency Disclaimer --}}
        <div class="p-5 rounded-2xl bg-white/90 border border-[#C5E3FA] text-xs text-berry-text leading-relaxed flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <p class="font-bold text-[#255075]">Catatan Penggunaan &amp; Privasi Sesi</p>
                <p>
                    Hasil pemeringkatan ini dihitung secara objektif dari matriks keputusan terverifikasi dan preferensi bobot pribadimu di sesi peramban ini (tanpa mengubah bobot narasumber resmi). Urutan rekomendasi berfungsi sebagai panduan pendukung keputusan pemilihan produk, bukan pengganti saran dokter spesialis kulit.
                </p>
            </div>
            <a href="{{ route('recommendations.general') }}"
               class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-full bg-[#EEF7FE] text-[#255075] hover:bg-[#C5E3FA] font-bold shrink-0 transition">
                <span>Buka Rekomendasi Umum</span>
                <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
            </a>
        </div>
    </section>
@endsection
