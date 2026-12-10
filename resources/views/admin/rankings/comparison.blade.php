@extends('layouts.admin')

@section('title', 'Perbandingan Ranking N1, N2 & Gabungan — Admin Cloudie Glow')
@section('heading', '16. Perbandingan Ranking 3 Skenario (N1 vs N2 vs Gabungan AIJ)')

@section('content')
    <div class="bg-white rounded-[22px] border border-[#E4D3E2] shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-xs sm:text-sm text-left">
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
                    @foreach ($comparison['rows'] as $row)
                        @php
                            $s1 = $row['scenarios']['SAW-N1-BASELINE'] ?? null;
                            $s2 = $row['scenarios']['SAW-N2-BASELINE'] ?? null;
                            $sa = $row['scenarios']['SAW-AIJ-COMBINED-SIM'] ?? null;
                        @endphp
                        <tr>
                            <td class="px-4 py-2.5 font-mono font-bold text-[#255075]">{{ $row['code'] }}</td>
                            <td class="px-4 py-2.5 font-semibold text-deep-plum">{{ $row['name'] }}</td>
                            <td class="px-4 py-2.5 text-right font-bold">#{{ $s1['rank_position'] ?? '-' }}{{ !empty($s1['is_tied']) ? '*' : '' }}</td>
                            <td class="px-4 py-2.5 text-right font-mono">{{ isset($s1['preference_score']) ? number_format((float) $s1['preference_score'], 8, ',', '.') : '-' }}</td>
                            <td class="px-4 py-2.5 text-right font-bold">#{{ $s2['rank_position'] ?? '-' }}{{ !empty($s2['is_tied']) ? '*' : '' }}</td>
                            <td class="px-4 py-2.5 text-right font-mono">{{ isset($s2['preference_score']) ? number_format((float) $s2['preference_score'], 8, ',', '.') : '-' }}</td>
                            <td class="px-4 py-2.5 text-right font-bold text-signature-pink">#{{ $sa['rank_position'] ?? '-' }}{{ !empty($sa['is_tied']) ? '*' : '' }}</td>
                            <td class="px-4 py-2.5 text-right font-mono font-bold text-signature-pink">{{ isset($sa['preference_score']) ? number_format((float) $sa['preference_score'], 8, ',', '.') : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
