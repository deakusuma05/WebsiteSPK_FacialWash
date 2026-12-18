@extends('layouts.app')

@section('title', 'Detail Perhitungan SAW & Perbandingan 3 Skenario Ranking — Cloudie Glow')

@section('content')
    <section class="bg-cloudie-hero border-b-2 border-[#DECBE2] py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col lg:flex-row lg:items-end justify-between gap-6">
            <div>
                <span class="inline-block px-3 py-1 rounded-full bg-white border border-[#C5E3FA] text-xs font-bold uppercase tracking-wider text-[#255075]">
                    SAW Calculation &amp; Competition Ranking Engine
                </span>
                <h1 class="font-editorial text-3xl sm:text-4xl font-bold text-deep-plum mt-2">
                    Rincian Matriks SAW &amp; Perbandingan Ranking (N1, N2, dan Gabungan AIJ)
                </h1>
                <p class="text-sm text-berry-text mt-2 max-w-3xl">
                    Tabel matriks keputusan, pembagi normalisasi, nilai kontribusi kriteria, dan urutan peringkat produk dari hasil perhitungan SAW.
                </p>
            </div>
            <a href="{{ route('about') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-white border border-[#C5E3FA] text-xs font-bold text-[#255075] hover:border-signature-pink hover:text-signature-pink transition shrink-0">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span>Lihat Detail Tahapan AHP</span>
            </a>
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 space-y-10">
        @if ($activeSawSession && is_array($activeSawSession->calculation_snapshot))
            @php
                $snap = $activeSawSession->calculation_snapshot;
                $criteriaList = $snap['criteria'] ?? [];
                $weights = $snap['weights'] ?? [];
                $dividers = $snap['dividers'] ?? [];
                $decisionMatrix = $snap['decision_matrix'] ?? [];
                $normalizedMatrix = $snap['normalized_matrix'] ?? [];
                $contributionMatrix = $snap['contribution_matrix'] ?? [];
                $simulation = $analysis['result'] ?? null;
                $rankings = $simulation['rows'] ?? $snap['rankings'] ?? [];
                if ($simulation) {
                    $contributionMatrix = array_column($rankings, 'contributions', 'code');
                }

                // Ordered A1..A30 for matrix inspection
                $orderedRankingsByCode = $rankings;
                usort($orderedRankingsByCode, fn ($a, $b) => ($a['numeric_order'] ?? 0) <=> ($b['numeric_order'] ?? 0));
            @endphp

            {{-- Scenario Selector Header --}}
            <div class="cloudie-frame rounded-[28px] p-6 sm:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-2">
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#FCE8F2] text-signature-pink border border-[#F4CFE2]">
                            Dataset: {{ $snap['dataset_version']['version_code'] ?? 'DS-2026-V1-BASELINE' }}
                        </span>
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#E3F2FD] text-[#255075] border border-[#BBDDF8]">
                            Sesi AHP: {{ $snap['ahp_session']['session_code'] ?? '-' }} (CR = {{ number_format((float) ($snap['ahp_session']['cr'] ?? 0), 6, ',', '.') }})
                        </span>
                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            Perhitungan Terverifikasi
                        </span>
                    </div>
                    <h2 class="font-editorial text-2xl sm:text-3xl font-bold text-deep-plum">
                        {{ $activeSawSession->name }}
                    </h2>
                </div>

                <div class="flex flex-wrap gap-2">
                    @foreach ([
                        'SAW-AIJ-COMBINED-SIM' => 'Gabungan N1 & N2',
                        'SAW-N1-BASELINE' => 'Narasumber 1 (N1)',
                        'SAW-N2-BASELINE' => 'Narasumber 2 (N2)',
                    ] as $code => $label)
                        @if ($sawSessions->has($code))
                            <a href="{{ route('saw.calculations', ['scenario' => $code]) }}"
                               class="px-4 py-2 rounded-full text-xs font-bold transition border {{ $selectedScenario === $code ? 'bg-signature-pink text-white border-signature-pink shadow-xs' : 'bg-white text-deep-plum border-[#D8CBE2] hover:border-signature-pink' }}">
                                {{ $label }}
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>

            {{-- Table 1: Dynamic Dividers & AHP Weights --}}
            <div class="cloudie-frame-pink rounded-[26px] p-6 sm:p-8 space-y-4">
                <h3 class="font-editorial text-xl sm:text-2xl font-bold text-deep-plum">
                    1. Tabel Bobot AHP (W<sub>j</sub>) &amp; Pembagi Dinamis SAW (Max Benefit / Min Cost)
                </h3>
                <div class="overflow-x-auto rounded-2xl border border-[#F2D5E4]">
                    <table class="min-w-full text-xs sm:text-sm text-left bg-white">
                        <thead class="bg-[#FCEBF4] text-deep-plum font-bold">
                            <tr>
                                <th class="px-4 py-3">Kode</th>
                                <th class="px-4 py-3">Nama Kriteria</th>
                                <th class="px-4 py-3">Atribut</th>
                                <th class="px-4 py-3 text-right">Skala</th>
                                <th class="px-4 py-3 text-right">Pembagi Dinamis (D<sub>j</sub>)</th>
                                <th class="px-4 py-3 text-right text-signature-pink">Bobot AHP (W<sub>j</sub>)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-soft-border">
                            @foreach ($criteriaList as $c)
                                @php $cCode = $c['code']; @endphp
                                <tr>
                                    <td class="px-4 py-2.5 font-bold text-deep-plum">{{ $cCode }}</td>
                                    <td class="px-4 py-2.5">{{ $c['name'] }}</td>
                                    <td class="px-4 py-2.5">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $c['attribute'] === 'cost' ? 'bg-[#E3F2FD] text-[#255075]' : 'bg-[#FCE8F2] text-signature-pink' }}">
                                            {{ ucfirst($c['attribute']) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-2.5 text-right font-mono">{{ $c['scale_min'] }}–{{ $c['scale_max'] }}</td>
                                    <td class="px-4 py-2.5 text-right font-mono font-bold text-[#255075]">
                                        {{ number_format((float) ($dividers[$cCode] ?? 0), 2, ',', '.') }}
                                        <span class="text-[11px] font-normal text-berry-text">({{ $c['attribute'] === 'cost' ? 'Min' : 'Max' }})</span>
                                    </td>
                                    <td class="px-4 py-2.5 text-right font-mono font-bold text-signature-pink">
                                        {{ number_format((float) ($weights[$cCode] ?? 0), 8, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @include('public.sensitivity')

            {{-- Tabbed Matrix Views (Decision Matrix, Normalized Matrix, Contribution Matrix, Ranking) --}}
            <div x-data="{ activeTab: 'ranking' }" class="cloudie-frame rounded-[28px] p-6 sm:p-8 space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-soft-border pb-4">
                    <div class="flex flex-wrap gap-2">
                        <button type="button" @click="activeTab = 'ranking'"
                                :class="activeTab === 'ranking' ? 'bg-signature-pink text-white border-signature-pink' : 'bg-[#F4F9FE] text-[#255075] border-[#C5E3FA]'"
                                class="px-4 py-2 rounded-full text-xs font-bold border transition">
                            Nilai Preferensi (V<sub>i</sub>) &amp; {{ $simulation ? 'Peringkat Simulasi' : 'Peringkat Awal' }}
                        </button>
                        <button type="button" @click="activeTab = 'decision'"
                                :class="activeTab === 'decision' ? 'bg-signature-pink text-white border-signature-pink' : 'bg-[#F4F9FE] text-[#255075] border-[#C5E3FA]'"
                                class="px-4 py-2 rounded-full text-xs font-bold border transition">
                            Matriks Keputusan (X<sub>ij</sub>)
                        </button>
                        <button type="button" @click="activeTab = 'normalized'"
                                :class="activeTab === 'normalized' ? 'bg-signature-pink text-white border-signature-pink' : 'bg-[#F4F9FE] text-[#255075] border-[#C5E3FA]'"
                                class="px-4 py-2 rounded-full text-xs font-bold border transition">
                            Matriks Normalisasi (R<sub>ij</sub>)
                        </button>
                        <button type="button" @click="activeTab = 'contribution'"
                                :class="activeTab === 'contribution' ? 'bg-signature-pink text-white border-signature-pink' : 'bg-[#F4F9FE] text-[#255075] border-[#C5E3FA]'"
                                class="px-4 py-2 rounded-full text-xs font-bold border transition">
                            Kontribusi Bobot {{ $simulation ? 'Simulasi' : '' }} (W<sub>j</sub> × R<sub>ij</sub>)
                        </button>
                        <button type="button" @click="activeTab = 'comparison'"
                                :class="activeTab === 'comparison' ? 'bg-signature-pink text-white border-signature-pink' : 'bg-[#F4F9FE] text-[#255075] border-[#C5E3FA]'"
                                class="px-4 py-2 rounded-full text-xs font-bold border transition">
                            Perbandingan 3 Skenario Awal (N1 vs N2 vs AIJ)
                        </button>
                    </div>
                    <span class="text-xs text-berry-text font-medium">
                        Total dievaluasi: <strong>{{ count($rankings) }} produk</strong>
                    </span>
                </div>

                {{-- Tab: Preference Score & Competition Ranking --}}
                <div x-show="activeTab === 'ranking'" class="overflow-x-auto rounded-2xl border border-[#DCE8F6]">
                    <table class="min-w-full text-xs sm:text-sm text-left bg-white">
                        <thead class="bg-[#EEF7FE] text-[#255075] font-bold">
                            <tr>
                                @if ($simulation)
                                    <th class="px-4 py-3">Posisi awal</th>
                                @endif
                                <th class="px-4 py-3">{{ $simulation ? 'Posisi baru' : 'Rank' }}</th>
                                <th class="px-4 py-3">Kode</th>
                                <th class="px-4 py-3">Produk Facial Wash</th>
                                <th class="px-4 py-3">Brand</th>
                                @if ($simulation)
                                    <th class="px-4 py-3 text-right">Skor awal</th>
                                    <th class="px-4 py-3 text-right">Skor baru</th>
                                    <th class="px-4 py-3">Perubahan skor</th>
                                @else
                                    <th class="px-4 py-3 text-right">Nilai Preferensi (V<sub>i</sub>)</th>
                                @endif
                                <th class="px-4 py-3">Kriteria Dominan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-soft-border">
                            @php $initialRows = array_column($snap['rankings'] ?? [], null, 'code'); @endphp
                            @foreach ($rankings as $row)
                                <tr class="{{ $row['rank_position'] <= 3 ? 'bg-[#FFF7FB]' : '' }}">
                                    @if ($simulation)
                                        @php
                                            $initial = $initialRows[$row['code']];
                                            $delta = round($row['preference_score'], 10) - round($initial['preference_score'], 10);
                                        @endphp
                                        <td class="px-4 py-2.5">#{{ $initial['rank_position'] }}</td>
                                    @endif
                                    <td class="px-4 py-2.5 font-bold">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs {{ $row['rank_position'] === 1 ? 'bg-signature-pink text-white' : ($row['rank_position'] <= 3 ? 'bg-[#FCE8F2] text-deep-plum' : 'bg-[#EEF7FE] text-[#255075]') }}">
                                            #{{ $row['rank_position'] }}{{ !empty($row['is_tied']) ? ' (Seri)' : '' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-2.5 font-mono font-bold text-[#255075]">{{ $row['code'] }}</td>
                                    <td class="px-4 py-2.5 font-semibold text-deep-plum">{{ $row['name'] }}</td>
                                    <td class="px-4 py-2.5 text-berry-text">{{ $row['brand_name'] ?? '-' }}</td>
                                    @if ($simulation)
                                        <td class="px-4 py-2.5 text-right font-mono">{{ number_format($initial['preference_score'], 10, ',', '.') }}</td>
                                    @endif
                                    <td class="px-4 py-2.5 text-right font-mono font-bold text-signature-pink">
                                        {{ number_format((float) $row['preference_score'], 10, ',', '.') }}
                                    </td>
                                    @if ($simulation)
                                        <td class="px-4 py-2.5 whitespace-nowrap">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold {{ $delta > 0 ? 'bg-emerald-50 text-emerald-700' : ($delta < 0 ? 'bg-rose-50 text-rose-700' : 'bg-[#EEF7FE] text-[#255075]') }}">
                                                @if ($delta > 0)
                                                    &uarr; Naik
                                                @elseif ($delta < 0)
                                                    &darr; Turun
                                                @else
                                                    Tetap
                                                @endif
                                            </span>
                                            <div class="font-mono text-xs mt-1">{{ $delta > 0 ? '+' : '' }}{{ number_format($delta, 10, ',', '.') }}</div>
                                        </td>
                                    @endif
                                    <td class="px-4 py-2.5 text-xs text-berry-text font-semibold">{{ $row['dominant_criterion_code'] ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Tab: Decision Matrix Xij --}}
                <div x-show="activeTab === 'decision'" style="display: none;" class="overflow-x-auto rounded-2xl border border-[#DCE8F6]">
                    <table class="min-w-full text-xs sm:text-sm text-left bg-white">
                        <thead class="bg-[#EEF7FE] text-[#255075] font-bold">
                            <tr>
                                <th class="px-4 py-3">Kode</th>
                                <th class="px-4 py-3">Nama Produk</th>
                                @foreach ($criteriaList as $c)
                                    <th class="px-4 py-3 text-right">{{ $c['code'] }} ({{ ucfirst($c['attribute']) }})</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-soft-border">
                            @foreach ($orderedRankingsByCode as $row)
                                @php $pCode = $row['code']; @endphp
                                <tr>
                                    <td class="px-4 py-2 font-mono font-bold text-[#255075]">{{ $pCode }}</td>
                                    <td class="px-4 py-2 font-medium text-deep-plum">{{ $row['name'] }}</td>
                                    @foreach ($criteriaList as $c)
                                        <td class="px-4 py-2 text-right font-mono">{{ (int) ($decisionMatrix[$pCode][$c['code']] ?? 0) }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Tab: Normalized Matrix Rij --}}
                <div x-show="activeTab === 'normalized'" style="display: none;" class="overflow-x-auto rounded-2xl border border-[#DCE8F6]">
                    <table class="min-w-full text-xs sm:text-sm text-left bg-white">
                        <thead class="bg-[#EEF7FE] text-[#255075] font-bold">
                            <tr>
                                <th class="px-4 py-3">Kode</th>
                                <th class="px-4 py-3">Nama Produk</th>
                                @foreach ($criteriaList as $c)
                                    <th class="px-4 py-3 text-right">R<sub>{{ $c['code'] }}</sub></th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-soft-border">
                            @foreach ($orderedRankingsByCode as $row)
                                @php $pCode = $row['code']; @endphp
                                <tr>
                                    <td class="px-4 py-2 font-mono font-bold text-[#255075]">{{ $pCode }}</td>
                                    <td class="px-4 py-2 font-medium text-deep-plum">{{ $row['name'] }}</td>
                                    @foreach ($criteriaList as $c)
                                        <td class="px-4 py-2 text-right font-mono">{{ number_format((float) ($normalizedMatrix[$pCode][$c['code']] ?? 0), 6, ',', '.') }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Tab: Weighted Contributions Wj * Rij --}}
                <div x-show="activeTab === 'contribution'" style="display: none;" class="overflow-x-auto rounded-2xl border border-[#DCE8F6]">
                    <table class="min-w-full text-xs sm:text-sm text-left bg-white">
                        <thead class="bg-[#FCEBF4] text-deep-plum font-bold">
                            <tr>
                                <th class="px-4 py-3">Kode</th>
                                <th class="px-4 py-3">Nama Produk</th>
                                @foreach ($criteriaList as $c)
                                    <th class="px-4 py-3 text-right">W×R ({{ $c['code'] }})</th>
                                @endforeach
                                <th class="px-4 py-3 text-right text-signature-pink">Total V<sub>i</sub></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-soft-border">
                            @foreach ($orderedRankingsByCode as $row)
                                @php $pCode = $row['code']; @endphp
                                <tr>
                                    <td class="px-4 py-2 font-mono font-bold text-[#255075]">{{ $pCode }}</td>
                                    <td class="px-4 py-2 font-medium text-deep-plum">{{ $row['name'] }}</td>
                                    @foreach ($criteriaList as $c)
                                        <td class="px-4 py-2 text-right font-mono">{{ number_format((float) ($contributionMatrix[$pCode][$c['code']] ?? 0), 8, ',', '.') }}</td>
                                    @endforeach
                                    <td class="px-4 py-2 text-right font-mono font-bold text-signature-pink">
                                        {{ number_format((float) $row['preference_score'], 8, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Tab: 3-Scenario Comparison --}}
                <div x-show="activeTab === 'comparison'" style="display: none;" class="overflow-x-auto rounded-2xl border border-[#DCE8F6]">
                    <table class="min-w-full text-xs sm:text-sm text-left bg-white">
                        <thead class="bg-[#EEF7FE] text-[#255075] font-bold">
                            <tr>
                                <th class="px-4 py-3">Kode</th>
                                <th class="px-4 py-3">Nama Produk</th>
                                <th class="px-4 py-3 text-right">Rank N1</th>
                                <th class="px-4 py-3 text-right">Skor N1</th>
                                <th class="px-4 py-3 text-right">Rank N2</th>
                                <th class="px-4 py-3 text-right">Skor N2</th>
                                <th class="px-4 py-3 text-right text-signature-pink">Rank AIJ</th>
                                <th class="px-4 py-3 text-right text-signature-pink">Skor AIJ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-soft-border">
                            @foreach ($comparison['rows'] as $cRow)
                                @php
                                    $s1 = $cRow['scenarios']['SAW-N1-BASELINE'] ?? null;
                                    $s2 = $cRow['scenarios']['SAW-N2-BASELINE'] ?? null;
                                    $sa = $cRow['scenarios']['SAW-AIJ-COMBINED-SIM'] ?? null;
                                @endphp
                                <tr>
                                    <td class="px-4 py-2 font-mono font-bold text-[#255075]">{{ $cRow['code'] }}</td>
                                    <td class="px-4 py-2 font-semibold text-deep-plum">{{ $cRow['name'] }}</td>
                                    <td class="px-4 py-2 text-right font-bold">#{{ $s1['rank_position'] ?? '-' }}{{ !empty($s1['is_tied']) ? '*' : '' }}</td>
                                    <td class="px-4 py-2 text-right font-mono">{{ isset($s1['preference_score']) ? number_format((float) $s1['preference_score'], 8, ',', '.') : '-' }}</td>
                                    <td class="px-4 py-2 text-right font-bold">#{{ $s2['rank_position'] ?? '-' }}{{ !empty($s2['is_tied']) ? '*' : '' }}</td>
                                    <td class="px-4 py-2 text-right font-mono">{{ isset($s2['preference_score']) ? number_format((float) $s2['preference_score'], 8, ',', '.') : '-' }}</td>
                                    <td class="px-4 py-2 text-right font-bold text-signature-pink">#{{ $sa['rank_position'] ?? '-' }}{{ !empty($sa['is_tied']) ? '*' : '' }}</td>
                                    <td class="px-4 py-2 text-right font-mono font-bold text-signature-pink">{{ isset($sa['preference_score']) ? number_format((float) $sa['preference_score'], 8, ',', '.') : '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </section>
@endsection
