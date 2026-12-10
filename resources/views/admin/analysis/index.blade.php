@extends('layouts.admin')

@section('title', 'Analisis Kontribusi & Sensitivitas — Admin Cloudie Glow')
@section('heading', '17–19. Analisis Kontribusi Kriteria, Sensitivitas & Evaluasi Keputusan')

@section('content')
    <div class="space-y-6">
        {{-- Top vs Bottom Alternative Summary --}}
        @php
            $top1 = $baseRankings[0] ?? null;
            $bottom1 = !empty($baseRankings) ? $baseRankings[count($baseRankings) - 1] : null;
            $baseRankByCode = collect($baseRankings)->pluck('rank_position', 'code');
        @endphp

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @if ($top1)
                <div class="cloudie-frame-pink rounded-[22px] p-6 space-y-2">
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#FCE8F2] text-signature-pink">Peringkat Tertinggi (#1)</span>
                    <h2 class="font-editorial text-xl font-bold text-deep-plum">{{ $top1['code'] }} — {{ $top1['name'] }}</h2>
                    <p class="font-mono text-sm font-bold text-signature-pink">V<sub>i</sub> = {{ number_format((float) $top1['preference_score'], 10, ',', '.') }}</p>
                    <p class="text-xs text-berry-text leading-relaxed">{{ $top1['explanation_summary'] }}</p>
                </div>
            @endif

            @if ($bottom1)
                <div class="cloudie-frame rounded-[22px] p-6 space-y-2">
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#E3F2FD] text-[#255075]">Peringkat Terendah (#{{ $bottom1['rank_position'] }})</span>
                    <h2 class="font-editorial text-xl font-bold text-deep-plum">{{ $bottom1['code'] }} — {{ $bottom1['name'] }}</h2>
                    <p class="font-mono text-sm font-bold text-[#255075]">V<sub>i</sub> = {{ number_format((float) $bottom1['preference_score'], 10, ',', '.') }}</p>
                    <p class="text-xs text-berry-text leading-relaxed">{{ $bottom1['explanation_summary'] }}</p>
                </div>
            @endif
        </div>

        {{-- Interactive Sensitivity Simulator (Does NOT overwrite official AHP weights!) --}}
        <div class="bg-white rounded-[22px] border border-[#E4D3E2] p-6 shadow-xs space-y-5">
            <div>
                <h2 class="font-editorial text-xl font-bold text-deep-plum">Simulasi Analisis Sensitivitas Proporsional</h2>
                <p class="text-xs text-berry-text mt-1">
                    Mengubah satu bobot kriteria dan menyesuaikan bobot lainnya secara proporsional (∑W = 1) menggunakan rumus <code>Wj_new = Wj_old × (1 - Wi_new)/(1 - Wi_old)</code> <strong>tanpa menimpa bobot resmi AHP di database</strong>.
                </p>
            </div>

            <form action="{{ route('admin.analysis.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end text-xs bg-[#F4F9FE] p-4 rounded-2xl border border-[#C5E3FA]">
                <div>
                    <label class="block font-bold mb-1">Kriteria yang Diuji</label>
                    <select name="target_criterion" class="w-full px-3 py-2 rounded-xl bg-white border border-[#C5E3FA]">
                        @foreach ($criteria as $c)
                            <option value="{{ $c->code }}" @selected($targetCode === $c->code)>{{ $c->code }} — {{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold mb-1">Bobot Skenario Baru (0,00 – 1,00)</label>
                    <input type="number" step="0.01" min="0" max="1" name="new_weight" value="{{ number_format($newTargetWeight, 4, '.', '') }}"
                           class="w-full px-3 py-2 rounded-xl bg-white border border-[#C5E3FA] font-mono font-bold">
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="px-5 py-2 rounded-full bg-signature-pink text-white font-bold">Uji Sensitivitas</button>
                    <a href="{{ route('admin.analysis.index') }}" class="px-4 py-2 rounded-full bg-white border border-soft-border font-bold">Reset</a>
                </div>
            </form>

            {{-- Weight Shift Summary --}}
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 text-xs">
                @foreach ($baseWeights as $cCode => $oldW)
                    <div class="p-3 rounded-xl border {{ $cCode === $targetCode ? 'bg-[#FFF2F8] border-[#E879AE]' : 'bg-white border-soft-border' }}">
                        <span class="font-bold text-deep-plum block">{{ $cCode }}</span>
                        <span class="text-berry-text block">Awal: <strong class="font-mono">{{ number_format((float) $oldW, 4, ',', '.') }}</strong></span>
                        <span class="text-[#255075] block">Baru: <strong class="font-mono">{{ number_format((float) ($scenarioWeights[$cCode] ?? 0), 4, ',', '.') }}</strong></span>
                    </div>
                @endforeach
            </div>

            {{-- Full 30-Product Recalculated Sensitivity Table --}}
            <div class="overflow-x-auto rounded-xl border border-[#DCE8F6]">
                <table class="min-w-full text-xs text-left">
                    <thead class="bg-[#EEF7FE] text-[#255075] font-bold">
                        <tr>
                            <th class="px-4 py-2.5">Rank Baru</th>
                            <th class="px-4 py-2.5">Rank Awal</th>
                            <th class="px-4 py-2.5">Perubahan</th>
                            <th class="px-4 py-2.5">Kode &amp; Produk</th>
                            <th class="px-4 py-2.5 text-right">Skor Skenario Baru</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-soft-border">
                        @foreach ($scenarioRankings as $sRow)
                            @php
                                $oldRank = (int) ($baseRankByCode[$sRow['code']] ?? $sRow['rank_position']);
                                $delta = $oldRank - (int) $sRow['rank_position'];
                            @endphp
                            <tr>
                                <td class="px-4 py-2 font-bold text-signature-pink">#{{ $sRow['rank_position'] }}</td>
                                <td class="px-4 py-2 font-mono">#{{ $oldRank }}</td>
                                <td class="px-4 py-2 font-bold {{ $delta > 0 ? 'text-emerald-700' : ($delta < 0 ? 'text-rose-700' : 'text-berry-text') }}">
                                    {{ $delta > 0 ? "+{$delta} Naik" : ($delta < 0 ? "{$delta} Turun" : 'Tetap') }}
                                </td>
                                <td class="px-4 py-2 font-semibold text-deep-plum">{{ $sRow['code'] }} — {{ $sRow['name'] }}</td>
                                <td class="px-4 py-2 text-right font-mono font-bold">{{ number_format((float) $sRow['preference_score'], 8, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
