@extends('layouts.app')

@section('title', 'Detail Perhitungan AHP & SAW Personal — Find My Match | Cloudie Glow')

@section('content')
    @php
        $ahpSnap = $ahpSession->calculation_snapshot ?? [];
        $codes = $ahpSnap['criteria_codes'] ?? ['C1', 'C2', 'C3', 'C4', 'C5'];
        $pairwiseMatrix = $ahpSnap['matrix'] ?? [];
        $colSums = $ahpSnap['column_sums'] ?? [];
        $ahpNormalized = $ahpSnap['normalized_matrix'] ?? [];
        $ahpWeights = $ahpSnap['weights'] ?? [];
        $weightedSums = $ahpSnap['weighted_sum_vector'] ?? [];
        $consistencyVec = $ahpSnap['consistency_vector'] ?? [];

        $sawSnap = $sawSession->calculation_snapshot ?? [];
        $criteriaList = $sawSnap['criteria'] ?? [];
        $sawWeights = $sawSnap['weights'] ?? [];
        $dividers = $sawSnap['dividers'] ?? [];
        $decisionMatrix = $sawSnap['decision_matrix'] ?? [];
        $normalizedMatrix = $sawSnap['normalized_matrix'] ?? [];
        $contributionMatrix = $sawSnap['contribution_matrix'] ?? [];
        $rankings = $sawSnap['rankings'] ?? [];

        $orderedByCode = $rankings;
        usort($orderedByCode, fn ($a, $b) => ($a['numeric_order'] ?? 0) <=> ($b['numeric_order'] ?? 0));
    @endphp

    <section class="bg-cloudie-hero border-b-2 border-[#DECBE2] py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col lg:flex-row lg:items-end justify-between gap-5">
            <div class="space-y-2">
                <span class="inline-block px-3 py-1 rounded-full bg-white border border-[#C5E3FA] text-xs font-bold text-[#255075]">
                    Transparansi Matematis • Sesi Konsultasi Personal
                </span>
                <h1 class="font-editorial text-3xl sm:text-4xl font-bold text-deep-plum">
                    Rincian Matriks AHP &amp; SAW Pribadimu
                </h1>
                <p class="text-xs sm:text-sm text-berry-text max-w-3xl">
                    Seluruh angka di bawah ini dihitung langsung dari {{ intdiv(count($codes) * (count($codes) - 1), 2) }} perbandingan prioritasmu dan matriks keputusan produk tanpa pembulatan di tengah proses.
                </p>
            </div>

            <a href="{{ route('wizard.results', $consumerSession->session_token) }}"
               class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-3 sm:py-2.5 rounded-full bg-signature-pink text-white text-xs font-bold shadow-xs hover:bg-[#d9629b] transition shrink-0">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span>Kembali ke Hasil Rekomendasi</span>
            </a>
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 space-y-10">
        {{-- Part 1: Personal AHP Matrices & Consistency Check --}}
        <div class="cloudie-frame-pink rounded-[28px] p-6 sm:p-8 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-signature-pink">Tahap 1 • Analytical Hierarchy Process (AHP)</span>
                    <h2 class="font-editorial text-2xl font-bold text-deep-plum mt-0.5">
                        Matriks Perbandingan Berpasangan &amp; Uji Konsistensi
                    </h2>
                </div>
                <div class="flex flex-wrap gap-2 text-xs font-mono">
                    <span class="px-3 py-1 rounded-full bg-white border border-soft-border">
                        &lambda;<sub>max</sub> = <strong>{{ number_format((float) $ahpSession->lambda_max, 6, ',', '.') }}</strong>
                    </span>
                    <span class="px-3 py-1 rounded-full bg-white border border-soft-border">
                        CI = <strong>{{ number_format((float) $ahpSession->ci, 6, ',', '.') }}</strong>
                    </span>
                    <span class="px-3 py-1 rounded-full bg-white border border-soft-border">
                        RI (n={{ $ahpSession->criteria_count }}) = <strong>{{ number_format((float) $ahpSession->ri, 2, ',', '.') }}</strong>
                    </span>
                    <span class="px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 font-bold">
                        CR = {{ number_format((float) $ahpSession->cr, 6, ',', '.') }} (&le; 0,10)
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Raw Pairwise Matrix --}}
                <div class="space-y-2">
                    <h3 class="font-sans text-sm font-bold text-deep-plum">A. Matriks Perbandingan Berpasangan ($A$)</h3>
                    <div class="overflow-x-auto rounded-2xl border border-[#F2D5E4]">
                        <table class="min-w-full text-xs text-right bg-white font-mono">
                            <thead class="bg-[#FCEBF4] text-deep-plum font-sans font-bold">
                                <tr>
                                    <th class="px-3 py-2.5 text-left">Kriteria</th>
                                    @foreach ($codes as $code)
                                        <th class="px-3 py-2.5">{{ $code }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-soft-border">
                                @foreach ($pairwiseMatrix as $i => $row)
                                    <tr>
                                        <td class="px-3 py-2 text-left font-sans font-bold text-deep-plum">{{ $codes[$i] ?? '' }}</td>
                                        @foreach ($row as $val)
                                            <td class="px-3 py-2">{{ number_format((float) $val, 4, ',', '.') }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                                <tr class="bg-[#FFF6FA] font-bold text-signature-pink">
                                    <td class="px-3 py-2 text-left font-sans">Jumlah Kolom</td>
                                    @foreach ($colSums as $sum)
                                        <td class="px-3 py-2">{{ number_format((float) $sum, 4, ',', '.') }}</td>
                                    @endforeach
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Normalized Matrix & Eigenvector Weights --}}
                <div class="space-y-2">
                    <h3 class="font-sans text-sm font-bold text-deep-plum">B. Normalisasi Kolom, Bobot Prioritas ($W_j$), &amp; Vektor Konsistensi</h3>
                    <div class="overflow-x-auto rounded-2xl border border-[#DCE8F5]">
                        <table class="min-w-full text-xs text-right bg-white font-mono">
                            <thead class="bg-[#EEF7FE] text-[#255075] font-sans font-bold">
                                <tr>
                                    <th class="px-3 py-2.5 text-left">Kriteria</th>
                                    <th class="px-3 py-2.5">Bobot ($W_j$)</th>
                                    <th class="px-3 py-2.5">$A \cdot W$</th>
                                    <th class="px-3 py-2.5">$(A \cdot W)_i / W_i$</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-soft-border">
                                @foreach ($codes as $i => $code)
                                    <tr>
                                        <td class="px-3 py-2 text-left font-sans font-bold text-deep-plum">{{ $code }}</td>
                                        <td class="px-3 py-2 font-bold text-signature-pink">{{ number_format((float) ($ahpWeights[$i] ?? 0), 6, ',', '.') }}</td>
                                        <td class="px-3 py-2">{{ number_format((float) ($weightedSums[$i] ?? 0), 6, ',', '.') }}</td>
                                        <td class="px-3 py-2 text-[#255075]">{{ number_format((float) ($consistencyVec[$i] ?? 0), 6, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Part 2: Personal SAW Dividers & Matrices --}}
        <div x-data="{ tab: 'ranking' }" class="cloudie-frame rounded-[28px] p-6 sm:p-8 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-[#255075]">Tahap 2 • Simple Additive Weighting (SAW)</span>
                    <h2 class="font-editorial text-2xl font-bold text-deep-plum mt-0.5">
                        Pembagi Dinamis, Normalisasi, &amp; Skor Preferensi ($V_i$)
                    </h2>
                </div>
                <span class="px-3 py-1 rounded-full bg-[#E3F2FD] text-[#255075] text-xs font-bold">
                    Mode: {{ ($sawSnap['ranking_mode'] ?? 'all_products') === 'filtered_only' ? 'Ranking Pilihan Saya' : 'Ranking Seluruh Produk' }}
                    ({{ count($rankings) }} Produk)
                </span>
            </div>

            {{-- Dynamic Dividers Summary --}}
            @if (! empty($dividers))
                <div class="grid grid-cols-1 min-[420px]:grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                    @foreach ($criteriaList as $c)
                        @php $cCode = $c['code']; @endphp
                        <div class="p-3.5 rounded-2xl bg-[#F8FBFF] border border-[#C5E3FA]">
                            <div class="flex items-center justify-between text-xs font-bold">
                                <span class="text-deep-plum">{{ $cCode }}</span>
                                <span class="text-[#255075]">{{ ucfirst($c['attribute']) }}</span>
                            </div>
                            <p class="text-xs text-berry-text break-words mt-0.5">{{ $c['name'] }}</p>
                            <p class="text-xs font-mono font-bold text-deep-plum mt-2">
                                Pembagi: {{ number_format((float) ($dividers[$cCode] ?? 0), 2, ',', '.') }}
                            </p>
                            <p class="text-[11px] font-mono text-signature-pink">
                                W = {{ number_format((float) ($sawWeights[$cCode] ?? 0), 6, ',', '.') }}
                            </p>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Matrix Tabs --}}
            <div class="grid grid-cols-1 min-[440px]:grid-cols-2 lg:flex lg:flex-wrap gap-2 border-b border-soft-border pb-4">
                @foreach ([
                    'ranking' => 'Nilai Preferensi & Ranking',
                    'decision' => 'Matriks Keputusan (Xij)',
                    'normalized' => 'Matriks Normalisasi (Rij)',
                    'contribution' => 'Kontribusi Bobot (Wj × Rij)',
                ] as $tKey => $tLabel)
                    <button type="button"
                            @click="tab = '{{ $tKey }}'"
                            :class="tab === '{{ $tKey }}' ? 'bg-signature-pink text-white border-signature-pink' : 'bg-[#F4F9FE] text-[#255075] border-[#C5E3FA]'"
                            class="px-4 py-2.5 sm:py-2 rounded-full border text-xs font-bold transition cursor-pointer text-center">
                        {{ $tLabel }}
                    </button>
                @endforeach
            </div>

            {{-- Ranking Tab --}}
            <div x-show="tab === 'ranking'" class="overflow-x-auto rounded-2xl border border-[#DCE8F5]">
                <table class="min-w-full text-xs sm:text-sm text-left bg-white">
                    <thead class="bg-[#EEF7FE] text-[#255075] font-bold">
                        <tr>
                            <th class="px-4 py-3">Rank</th>
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Produk</th>
                            <th class="px-4 py-3 text-right">Nilai Preferensi ($V_i$)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-soft-border">
                        @forelse ($rankings as $r)
                            <tr>
                                <td class="px-4 py-2.5 font-bold text-deep-plum">
                                    #{{ $r['rank_position'] }}{{ !empty($r['is_tied']) ? ' (Seri)' : '' }}
                                </td>
                                <td class="px-4 py-2.5 font-mono font-bold">{{ $r['code'] }}</td>
                                <td class="px-4 py-2.5">{{ $r['name'] }}</td>
                                <td class="px-4 py-2.5 text-right font-mono font-bold text-signature-pink">
                                    {{ number_format((float) $r['preference_score'], 8, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-berry-text">
                                    Tidak ada produk yang masuk dalam cakupan filter perhitungan ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Decision Matrix Tab --}}
            <div x-show="tab === 'decision'" style="display: none;" class="overflow-x-auto rounded-2xl border border-[#DCE8F5]">
                <table class="min-w-full text-xs text-right bg-white font-mono">
                    <thead class="bg-[#FCEBF4] text-deep-plum font-sans font-bold">
                        <tr>
                            <th class="px-4 py-3 text-left">Kode</th>
                            <th class="px-4 py-3 text-left">Produk</th>
                            @foreach ($criteriaList as $c)
                                <th class="px-4 py-3">{{ $c['code'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-soft-border">
                        @foreach ($orderedByCode as $r)
                            @php $pCode = $r['code']; @endphp
                            <tr>
                                <td class="px-4 py-2 text-left font-bold">{{ $pCode }}</td>
                                <td class="px-4 py-2 text-left font-sans">{{ $r['name'] }}</td>
                                @foreach ($criteriaList as $c)
                                    <td class="px-4 py-2">{{ number_format((float) ($decisionMatrix[$pCode][$c['code']] ?? 0), 0, ',', '.') }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Normalized Matrix Tab --}}
            <div x-show="tab === 'normalized'" style="display: none;" class="overflow-x-auto rounded-2xl border border-[#DCE8F5]">
                <table class="min-w-full text-xs text-right bg-white font-mono">
                    <thead class="bg-[#EEF7FE] text-[#255075] font-sans font-bold">
                        <tr>
                            <th class="px-4 py-3 text-left">Kode</th>
                            <th class="px-4 py-3 text-left">Produk</th>
                            @foreach ($criteriaList as $c)
                                <th class="px-4 py-3">{{ $c['code'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-soft-border">
                        @foreach ($orderedByCode as $r)
                            @php $pCode = $r['code']; @endphp
                            <tr>
                                <td class="px-4 py-2 text-left font-bold">{{ $pCode }}</td>
                                <td class="px-4 py-2 text-left font-sans">{{ $r['name'] }}</td>
                                @foreach ($criteriaList as $c)
                                    <td class="px-4 py-2">{{ number_format((float) ($normalizedMatrix[$pCode][$c['code']] ?? 0), 6, ',', '.') }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Contribution Matrix Tab --}}
            <div x-show="tab === 'contribution'" style="display: none;" class="overflow-x-auto rounded-2xl border border-[#DCE8F5]">
                <table class="min-w-full text-xs text-right bg-white font-mono">
                    <thead class="bg-[#FCEBF4] text-deep-plum font-sans font-bold">
                        <tr>
                            <th class="px-4 py-3 text-left">Kode</th>
                            <th class="px-4 py-3 text-left">Produk</th>
                            @foreach ($criteriaList as $c)
                                <th class="px-4 py-3">{{ $c['code'] }}</th>
                            @endforeach
                            <th class="px-4 py-3 text-signature-pink">Total ($V_i$)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-soft-border">
                        @foreach ($orderedByCode as $r)
                            @php $pCode = $r['code']; @endphp
                            <tr>
                                <td class="px-4 py-2 text-left font-bold">{{ $pCode }}</td>
                                <td class="px-4 py-2 text-left font-sans">{{ $r['name'] }}</td>
                                @foreach ($criteriaList as $c)
                                    <td class="px-4 py-2">{{ number_format((float) ($contributionMatrix[$pCode][$c['code']] ?? 0), 6, ',', '.') }}</td>
                                @endforeach
                                <td class="px-4 py-2 font-bold text-signature-pink">
                                    {{ number_format((float) $r['preference_score'], 6, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@endsection
