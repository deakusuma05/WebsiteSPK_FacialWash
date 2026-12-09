@extends('layouts.app')

@section('title', 'Hasil Perhitungan & Perangkingan SAW — Cloudie Glow')

@section('content')
    @php
        $top = $sawResult['top_product'] ?? null;
        $weights = $sawResult['ahp_weights'] ?? [];
        $dividers = $sawResult['dividers'] ?? [];
        $rankings = $sawResult['rankings'] ?? [];
        $decisionRows = $sawResult['decision_matrix'] ?? [];
        $normalizedRows = $sawResult['normalized_matrix'] ?? [];
        $datasetMeta = $sawResult['dataset_version'] ?? [];
        $summaryMeta = $sawResult['summary'] ?? [];
        $ahpCr = (float) ($ahpResult['cr'] ?? 0.0);
    @endphp

    <section class="bg-cloudie-hero border-b-2 border-[#DECBE2] py-10 sm:py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div class="space-y-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full bg-white border border-[#C5E3FA] text-xs font-bold uppercase tracking-wider text-[#255075]">
                            <i data-lucide="award" class="w-3.5 h-3.5 text-signature-pink"></i>
                            Phase 5 • Hasil Perhitungan &amp; Ranking SAW
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-xs font-bold text-emerald-700">
                            <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>
                            CR AHP = {{ number_format($ahpCr, 6, ',', '.') }} (Valid)
                        </span>
                    </div>
                    <h1 class="font-editorial text-3xl sm:text-4xl font-bold text-deep-plum">
                        Peringkat Rekomendasi <span class="italic text-signature-pink">Facial Wash</span> Anda
                    </h1>
                    <p class="text-sm text-berry-text max-w-3xl">
                        Dihitung secara dinamis menggunakan metode <strong>Simple Additive Weighting (SAW)</strong> pada <strong>{{ $summaryMeta['evaluated_product_count'] ?? 30 }} alternatif produk</strong> (dataset <code>{{ $datasetMeta['version_code'] ?? 'DS-2026-V1-BASELINE' }}</code>) dengan bobot prioritas AHP sesi Anda sendiri.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <a href="{{ route('ahp.summary') }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-white text-[#255075] border border-[#BBDDF8] text-xs sm:text-sm font-semibold hover:border-signature-pink hover:text-signature-pink transition">
                        <i data-lucide="arrow-left" class="w-4 h-4"></i>
                        <span>Ringkasan Bobot AHP</span>
                    </a>

                    <a href="{{ route('ahp.index') }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-white text-deep-plum border border-soft-border text-xs sm:text-sm font-semibold hover:border-signature-pink transition">
                        <i data-lucide="pencil" class="w-4 h-4"></i>
                        <span>Ubah Perbandingan AHP</span>
                    </a>

                    <form action="{{ route('ahp.reset') }}" method="POST">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-pink-mist text-deep-plum border border-soft-border text-xs sm:text-sm font-semibold hover:border-signature-pink transition cursor-pointer">
                            <i data-lucide="rotate-ccw" class="w-4 h-4 text-signature-pink"></i>
                            <span>Mulai Sesi Baru</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 space-y-8">
        {{-- Top Recommendation Highlight & AHP Weights Summary --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            @if ($top)
                <div class="lg:col-span-6 cloudie-frame-pink rounded-[26px] p-6 sm:p-8 flex flex-col justify-between space-y-5">
                    <div class="space-y-2">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-signature-pink text-white text-xs font-bold">
                            <i data-lucide="crown" class="w-3.5 h-3.5"></i>
                            Peringkat #1 Rekomendasi Personal
                        </span>
                        <div class="flex items-center gap-2 pt-1">
                            <span class="px-2.5 py-0.5 rounded-lg bg-pink-mist border border-[#F4CFE2] text-xs font-bold text-signature-pink">
                                {{ $top['code'] }}
                            </span>
                            <span class="text-xs font-semibold text-berry-text">{{ $top['brand_name'] }}</span>
                        </div>
                        <h2 class="font-editorial text-2xl sm:text-3xl font-bold text-deep-plum leading-snug">
                            {{ $top['name'] }}
                        </h2>
                        <p class="text-xs sm:text-sm text-berry-text">
                            {{ $top['explanation_summary'] }}
                        </p>
                    </div>

                    <div class="grid grid-cols-2 gap-4 pt-3 border-t border-soft-border">
                        <div class="p-3.5 rounded-2xl bg-[#FFF7FB] border border-[#F4CFE2]">
                            <span class="text-[11px] font-bold text-berry-text block">Skor Preferensi (V<sub>i</sub>)</span>
                            <span class="font-editorial text-2xl font-bold text-signature-pink">
                                {{ number_format((float) $top['preference_score'], 6, ',', '.') }}
                            </span>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-[#EEF7FE] border border-[#C5E3FA]">
                            <span class="text-[11px] font-bold text-[#255075] block">Kriteria Dominan</span>
                            <span class="text-sm font-bold text-deep-plum block mt-1">
                                {{ $top['dominant_criterion_code'] }} — {{ $top['dominant_criterion_name'] }}
                            </span>
                        </div>
                    </div>
                </div>
            @endif

            <div class="lg:col-span-6 cloudie-frame rounded-[26px] p-6 sm:p-8 space-y-4">
                <div class="flex items-center justify-between border-b border-soft-border pb-3">
                    <div>
                        <h2 class="font-editorial text-xl font-bold text-deep-plum">Bobot AHP &amp; Pembagi Normalisasi SAW</h2>
                        <p class="text-xs text-berry-text">Bobot dari sesi AHP aktif Anda dan tipe Benefit/Cost dataset.</p>
                    </div>
                </div>

                <div class="space-y-2.5">
                    @foreach ($weights as $w)
                        @php $div = $dividers[$w['code']] ?? null; @endphp
                        <div class="p-3 rounded-2xl bg-[#FFF9FC] border border-soft-border flex flex-wrap items-center justify-between gap-2 text-xs sm:text-sm">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-lg bg-white border border-[#F4CFE2] font-bold text-signature-pink">{{ $w['code'] }}</span>
                                <span class="font-bold text-deep-plum">{{ $w['name'] }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $w['attribute'] === 'cost' ? 'bg-[#E7F4FE] text-[#255075] border border-[#BBDDF8]' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                                    {{ strtoupper($w['attribute']) }}
                                </span>
                            </div>

                            <div class="flex items-center gap-3 font-mono text-xs">
                                @if ($div)
                                    <span class="text-berry-text">
                                        {{ $div['rule'] === 'min' ? 'Min' : 'Max' }} = <strong>{{ number_format((float) $div['value'], 0, ',', '.') }}</strong>
                                    </span>
                                @endif
                                <span class="px-2.5 py-1 rounded-full bg-white border border-soft-border font-bold text-deep-plum">
                                    W = {{ number_format((float) $w['weight'], 6, ',', '.') }} ({{ number_format((float) $w['percentage'], 2, ',', '.') }}%)
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Full 30-Product Ranking Table --}}
        <div class="cloudie-frame rounded-[28px] p-6 sm:p-8 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-soft-border pb-4">
                <div>
                    <h2 class="font-editorial text-2xl font-bold text-deep-plum">
                        Peringkat Lengkap 30 Produk Facial Wash
                    </h2>
                    <p class="text-xs sm:text-sm text-berry-text mt-0.5">
                        {{ $summaryMeta['tie_rule'] ?? '' }}
                    </p>
                </div>
                <span class="px-3.5 py-1.5 rounded-full bg-[#EEF7FE] border border-[#BBDDF8] text-xs font-bold text-[#255075] shrink-0">
                    Total {{ count($rankings) }} Alternatif
                </span>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-[#DCE8F6]">
                <table class="min-w-full text-xs sm:text-sm text-left bg-white">
                    <thead class="bg-[#EEF7FE] text-[#255075] font-bold">
                        <tr>
                            <th class="px-4 py-3 border-b border-[#DCE8F6]">Rank</th>
                            <th class="px-4 py-3 border-b border-[#DCE8F6]">Kode</th>
                            <th class="px-4 py-3 border-b border-[#DCE8F6]">Produk &amp; Brand</th>
                            <th class="px-4 py-3 border-b border-[#DCE8F6] text-right">Skor Preferensi (V<sub>i</sub>)</th>
                            <th class="px-4 py-3 border-b border-[#DCE8F6]">Kriteria Dominan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-soft-border">
                        @foreach ($rankings as $row)
                            <tr class="{{ $row['rank'] <= 3 ? 'bg-[#FFF9FC]' : '' }} hover:bg-pink-mist/40 transition">
                                <td class="px-4 py-3 font-bold">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs {{ $row['rank'] === 1 ? 'bg-signature-pink text-white' : ($row['rank'] <= 3 ? 'bg-[#FCE8F2] text-signature-pink border border-[#F4CFE2]' : 'bg-[#F8FBFF] text-deep-plum border border-[#DCE8F6]') }}">
                                        #{{ $row['rank'] }}
                                    </span>
                                    @if ($row['is_tied'])
                                        <span class="ml-1 text-[10px] font-bold text-amber-700 bg-amber-50 border border-amber-200 px-1.5 py-0.5 rounded-full">
                                            Seri
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-mono font-bold text-berry-text">{{ $row['code'] }}</td>
                                <td class="px-4 py-3">
                                    <a href="{{ route('products.show', $row['slug']) }}" class="font-bold text-deep-plum hover:text-signature-pink transition">
                                        {{ $row['name'] }}
                                    </a>
                                    <span class="block text-xs text-berry-text">{{ $row['brand_name'] }}</span>
                                </td>
                                <td class="px-4 py-3 text-right font-mono font-bold text-deep-plum">
                                    {{ number_format((float) $row['preference_score'], 6, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-xs font-semibold text-[#255075]">
                                    {{ $row['dominant_criterion_code'] }} — {{ $row['dominant_criterion_name'] }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Collapsible Technical Matrices: Decision Matrix & Normalized Matrix --}}
        <div x-data="{ tab: 'normalized' }" class="cloudie-frame rounded-[28px] p-6 sm:p-8 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-soft-border pb-4">
                <div>
                    <h2 class="font-editorial text-xl sm:text-2xl font-bold text-deep-plum">Matriks Keputusan &amp; Matriks Normalisasi SAW</h2>
                    <p class="text-xs text-berry-text mt-0.5">Data mentah 30 × 5 dari database dan hasil normalisasi Benefit/Cost ($R_{ij}$).</p>
                </div>

                <div class="flex gap-2">
                    <button type="button"
                            @click="tab = 'normalized'"
                            :class="tab === 'normalized' ? 'bg-signature-pink text-white border-signature-pink' : 'bg-white text-deep-plum border-soft-border'"
                            class="px-4 py-2 rounded-full border text-xs font-bold transition cursor-pointer">
                        Matriks Normalisasi (R<sub>ij</sub>)
                    </button>
                    <button type="button"
                            @click="tab = 'decision'"
                            :class="tab === 'decision' ? 'bg-signature-pink text-white border-signature-pink' : 'bg-white text-deep-plum border-soft-border'"
                            class="px-4 py-2 rounded-full border text-xs font-bold transition cursor-pointer">
                        Matriks Keputusan (X<sub>ij</sub>)
                    </button>
                </div>
            </div>

            <div x-show="tab === 'normalized'" class="overflow-x-auto rounded-2xl border border-[#DCE8F6]">
                <table class="min-w-full text-xs sm:text-sm text-left bg-white">
                    <thead class="bg-[#EEF7FE] text-[#255075] font-bold">
                        <tr>
                            <th class="px-4 py-3 border-b border-[#DCE8F6]">Kode</th>
                            <th class="px-4 py-3 border-b border-[#DCE8F6]">Produk</th>
                            @foreach (['C1', 'C2', 'C3', 'C4', 'C5'] as $cCode)
                                <th class="px-4 py-3 border-b border-[#DCE8F6] text-right">R<sub>{{ $cCode }}</sub></th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-soft-border">
                        @foreach ($normalizedRows as $row)
                            <tr>
                                <td class="px-4 py-2.5 font-mono font-bold text-berry-text">{{ $row['code'] }}</td>
                                <td class="px-4 py-2.5 font-medium text-deep-plum">{{ $row['name'] }}</td>
                                @foreach (['C1', 'C2', 'C3', 'C4', 'C5'] as $cCode)
                                    <td class="px-4 py-2.5 text-right font-mono text-deep-plum">
                                        {{ number_format((float) $row['normalized'][$cCode], 6, ',', '.') }}
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div x-show="tab === 'decision'" style="display: none;" class="overflow-x-auto rounded-2xl border border-[#DCE8F6]">
                <table class="min-w-full text-xs sm:text-sm text-left bg-white">
                    <thead class="bg-[#FFF2F8] text-deep-plum font-bold">
                        <tr>
                            <th class="px-4 py-3 border-b border-soft-border">Kode</th>
                            <th class="px-4 py-3 border-b border-soft-border">Produk</th>
                            @foreach (['C1', 'C2', 'C3', 'C4', 'C5'] as $cCode)
                                <th class="px-4 py-3 border-b border-soft-border text-right">{{ $cCode }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-soft-border">
                        @foreach ($decisionRows as $row)
                            <tr>
                                <td class="px-4 py-2.5 font-mono font-bold text-berry-text">{{ $row['code'] }}</td>
                                <td class="px-4 py-2.5 font-medium text-deep-plum">{{ $row['name'] }}</td>
                                @foreach (['C1', 'C2', 'C3', 'C4', 'C5'] as $cCode)
                                    <td class="px-4 py-2.5 text-right font-mono text-deep-plum">
                                        {{ number_format((float) $row['scores'][$cCode], 0, ',', '.') }}
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@endsection
