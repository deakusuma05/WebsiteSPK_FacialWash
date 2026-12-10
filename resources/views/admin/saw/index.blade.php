@extends('layouts.admin')

@section('title', 'Perhitungan SAW — Admin Cloudie Glow')
@section('heading', '12. Perhitungan Normalisasi & Preferensi SAW')

@section('content')
    <div class="space-y-6">
        <div class="bg-white rounded-[22px] border border-[#E4D3E2] p-5 flex flex-wrap items-center justify-between gap-3 shadow-xs">
            <div class="flex flex-wrap gap-2">
                @foreach ([
                    'SAW-AIJ-COMBINED-SIM' => 'Gabungan AIJ',
                    'SAW-N1-BASELINE' => 'Narasumber 1 (N1)',
                    'SAW-N2-BASELINE' => 'Narasumber 2 (N2)',
                ] as $code => $label)
                    <a href="{{ route('admin.saw.index', ['scenario' => $code]) }}"
                       class="px-4 py-2 rounded-full text-xs font-bold border transition {{ $selectedCode === $code ? 'bg-signature-pink text-white border-signature-pink' : 'bg-[#FFF7FB] text-deep-plum border-[#DECBE2]' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            @if ($activeSession)
                <div class="flex flex-wrap gap-2">
                    <form action="{{ route('admin.saw.recalculate', $activeSession->session_code) }}" method="POST">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-full bg-[#255075] text-white text-xs font-bold">
                            <span data-submit-label>Hitung Ulang Skenario Ini</span>
                        </button>
                    </form>
                    <a href="{{ route('admin.export.saw', [$activeSession, 'format' => 'xlsx']) }}"
                       class="px-4 py-2 rounded-full bg-[#FCE8F2] text-deep-plum border border-[#F3C6DE] text-xs font-bold hover:bg-signature-pink hover:text-white transition">
                        Export .XLSX
                    </a>
                </div>
            @endif
        </div>

        @if ($activeSession && is_array($activeSession->calculation_snapshot))
            @php
                $snap = $activeSession->calculation_snapshot;
                $criteriaList = $snap['criteria'] ?? [];
                $weights = $snap['weights'] ?? [];
                $dividers = $snap['dividers'] ?? [];
                $normalizedMatrix = $snap['normalized_matrix'] ?? [];
                $contributionMatrix = $snap['contribution_matrix'] ?? [];
                $rankings = $snap['rankings'] ?? [];
                $ordered = $rankings;
                usort($ordered, fn ($a, $b) => ($a['numeric_order'] ?? 0) <=> ($b['numeric_order'] ?? 0));
            @endphp

            <div class="bg-white rounded-[22px] border border-[#E4D3E2] p-6 shadow-xs space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-editorial text-xl font-bold text-deep-plum">{{ $activeSession->name }}</h2>
                        <p class="text-xs text-berry-text">Dataset: {{ $snap['dataset_version']['version_code'] ?? '-' }} • AHP: {{ $snap['ahp_session']['session_code'] ?? '-' }}</p>
                    </div>
                    <div class="flex gap-2 text-xs">
                        @if ($activeSession->needs_recalculation)
                            <span class="px-3 py-1 rounded-full bg-amber-100 text-amber-800 font-bold">Perlu Hitung Ulang</span>
                        @endif
                        <span class="px-3 py-1 rounded-full font-bold {{ $activeSession->is_simulation ? 'bg-[#E3F2FD] text-[#255075]' : 'bg-emerald-100 text-emerald-800' }}">
                            {{ $activeSession->is_simulation ? 'Draf' : 'Data Resmi' }}
                        </span>
                    </div>
                </div>

                {{-- Dividers & Weights --}}
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 text-xs">
                    @foreach ($criteriaList as $c)
                        @php $cCode = $c['code']; @endphp
                        <div class="p-3 rounded-xl bg-[#F4F9FE] border border-[#C5E3FA]">
                            <span class="font-bold text-[#255075] block">{{ $cCode }} ({{ ucfirst($c['attribute']) }})</span>
                            <span class="block mt-1">Pembagi: <strong class="font-mono">{{ $dividers[$cCode] ?? '-' }}</strong></span>
                            <span class="block">Bobot: <strong class="font-mono text-signature-pink">{{ number_format((float) ($weights[$cCode] ?? 0), 6, ',', '.') }}</strong></span>
                        </div>
                    @endforeach
                </div>

                {{-- Normalization & Contribution Table --}}
                <div class="overflow-x-auto rounded-xl border border-[#DCE8F6]">
                    <table class="min-w-full text-xs text-left">
                        <thead class="bg-[#EEF7FE] text-[#255075] font-bold">
                            <tr>
                                <th class="px-3 py-2.5">Kode</th>
                                <th class="px-3 py-2.5">Produk</th>
                                @foreach ($criteriaList as $c)
                                    <th class="px-3 py-2.5 text-right">R<sub>{{ $c['code'] }}</sub></th>
                                @endforeach
                                @foreach ($criteriaList as $c)
                                    <th class="px-3 py-2.5 text-right">W×R<sub>{{ $c['code'] }}</sub></th>
                                @endforeach
                                <th class="px-3 py-2.5 text-right text-signature-pink">V<sub>i</sub></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-soft-border">
                            @foreach ($ordered as $row)
                                @php $pCode = $row['code']; @endphp
                                <tr>
                                    <td class="px-3 py-2 font-mono font-bold text-[#255075]">{{ $pCode }}</td>
                                    <td class="px-3 py-2 font-semibold text-deep-plum max-w-[200px] truncate" title="{{ $row['name'] }}">{{ $row['name'] }}</td>
                                    @foreach ($criteriaList as $c)
                                        <td class="px-3 py-2 text-right font-mono">{{ number_format((float) ($normalizedMatrix[$pCode][$c['code']] ?? 0), 4, ',', '.') }}</td>
                                    @endforeach
                                    @foreach ($criteriaList as $c)
                                        <td class="px-3 py-2 text-right font-mono">{{ number_format((float) ($contributionMatrix[$pCode][$c['code']] ?? 0), 5, ',', '.') }}</td>
                                    @endforeach
                                    <td class="px-3 py-2 text-right font-mono font-bold text-signature-pink">{{ number_format((float) $row['preference_score'], 8, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
