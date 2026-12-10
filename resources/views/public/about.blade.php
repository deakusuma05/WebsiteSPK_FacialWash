@extends('layouts.app')

@section('title', 'Tentang Metode & Detail Perhitungan AHP — Cloudie Glow')

@section('content')
    <section class="bg-cloudie-hero border-b-2 border-[#DECBE2] py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <span class="inline-block px-3 py-1 rounded-full bg-white border border-[#C5E3FA] text-xs font-bold uppercase tracking-wider text-[#255075]">
                Methodology &amp; Live AHP Engine
            </span>
            <h1 class="font-editorial text-3xl sm:text-4xl font-bold text-deep-plum mt-2">
                Kombinasi Metode AHP &amp; SAW serta Rincian Tahapan AHP
            </h1>
            <p class="text-sm text-berry-text mt-2 max-w-3xl">
                Rincian bobot kriteria dan pengujian konsistensi yang dihitung menggunakan metode AHP dan penggabungan Geometric Mean kedua narasumber.
            </p>
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 space-y-10">
        {{-- Overview Cards --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-7">
            <div class="cloudie-frame-pink rounded-[24px] p-7 space-y-3">
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#FCE8F2] text-signature-pink border border-[#F4CFE2]">Tahap 1 • AHP</span>
                <h2 class="font-editorial text-2xl font-bold text-deep-plum">Analytical Hierarchy Process</h2>
                <p class="text-sm text-berry-text leading-relaxed">
                    Menentukan bobot prioritas lima kriteria (C1–C5) melalui perbandingan berpasangan skala Saaty 1–9 dan menguji rasio konsistensi dengan batas <strong>CR ≤ 0,10</strong> (Random Index RI = 1,12 untuk n = 5). Untuk rekomendasi umum, matriks Narasumber 1 dan Narasumber 2 digabung menggunakan <strong>Geometric Mean (AIJ)</strong> sebelum dihitung ulang.
                </p>
            </div>

            <div class="cloudie-frame rounded-[24px] p-7 space-y-3">
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#E3F2FD] text-[#255075] border border-[#BBDDF8]">Tahap 2 • SAW</span>
                <h2 class="font-editorial text-2xl font-bold text-deep-plum">Simple Additive Weighting</h2>
                <p class="text-sm text-berry-text leading-relaxed">
                    Menormalisasi matriks keputusan 30 alternatif produk secara dinamis (kriteria Benefit dibagi nilai maksimum, kriteria Cost membagi nilai minimum dengan nilai alternatif), lalu mengalikan matriks ternormalisasi dengan bobot AHP valid untuk memperoleh skor preferensi relatif.
                </p>
                <div class="pt-1">
                    <a href="{{ route('saw.calculations') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#E3F2FD] text-[#255075] border border-[#BBDDF8] text-xs font-bold hover:bg-signature-pink hover:text-white hover:border-signature-pink transition">
                        <span>Buka Tabel Lengkap SAW &amp; 3 Skenario Ranking</span>
                        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            </div>
        </div>

        {{-- Full Step-by-Step AHP Calculation Inspector --}}
        @if ($activeAhpSession && is_array($activeAhpSession->calculation_snapshot))
            @php
                $snap = $activeAhpSession->calculation_snapshot;
                $codes = $snap['criteria_codes'] ?? ['C1', 'C2', 'C3', 'C4', 'C5'];
            @endphp

            <div class="cloudie-frame rounded-[28px] p-6 sm:p-9 space-y-8">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-soft-border pb-6">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-signature-pink">Detail Perhitungan Matematis AHP</span>
                        <h2 class="font-editorial text-2xl sm:text-3xl font-bold text-deep-plum mt-1">
                            {{ $activeAhpSession->name }}
                        </h2>
                        <div class="flex flex-wrap items-center gap-2 mt-2 text-xs">
                            <span class="px-3 py-1 rounded-full font-bold {{ $activeAhpSession->is_consistent ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                CR = {{ number_format((float) $activeAhpSession->cr, 8, ',', '.') }} ({{ $activeAhpSession->is_consistent ? 'KONSISTEN ≤ 0,10' : 'TIDAK KONSISTEN' }})
                            </span>
                            @if ($activeAhpSession->is_simulation)
                                <span class="px-3 py-1 rounded-full font-semibold bg-[#E3F2FD] text-[#255075] border border-[#BBDDF8]">
                                    Draf Perhitungan
                                </span>
                            @else
                                <span class="px-3 py-1 rounded-full font-semibold bg-[#FCE8F2] text-deep-plum border border-[#F4CFE2]">
                                    Data Terverifikasi
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Session Switcher --}}
                    <div class="flex flex-wrap gap-2">
                        @foreach ([
                            'AHP-AIJ-COMBINED-SIM' => 'Gabungan N1 & N2',
                            'AHP-N1-ORIGINAL' => 'Narasumber 1 (N1)',
                            'AHP-N2-REVISED' => 'Narasumber 2 (N2)',
                        ] as $code => $label)
                            @if ($ahpSessions->has($code))
                                <a href="{{ route('about', ['session' => $code]) }}"
                                   class="px-4 py-2 rounded-full text-xs font-bold transition border {{ $selectedCode === $code ? 'bg-signature-pink text-white border-signature-pink shadow-xs' : 'bg-white text-deep-plum border-[#D8CBE2] hover:border-signature-pink' }}">
                                    {{ $label }}
                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>

                {{-- Step 1 & 2: Pairwise Matrix & Column Sums --}}
                <div class="space-y-3">
                    <h3 class="font-sans text-base font-bold text-deep-plum">
                        Tahap 1 &amp; 2 — Matriks Perbandingan Berpasangan (A) dan Jumlah Kolom (S<sub>j</sub>)
                    </h3>
                    <div class="overflow-x-auto rounded-2xl border border-[#DCE8F6]">
                        <table class="min-w-full text-xs sm:text-sm text-left bg-white">
                            <thead class="bg-[#EEF7FE] text-[#255075] font-bold">
                                <tr>
                                    <th class="px-4 py-3 border-b border-[#DCE8F6]">Kriteria</th>
                                    @foreach ($codes as $c)
                                        <th class="px-4 py-3 border-b border-[#DCE8F6] text-right">{{ $c }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-soft-border">
                                @foreach ($snap['matrix'] as $i => $row)
                                    <tr>
                                        <td class="px-4 py-2.5 font-bold text-deep-plum bg-[#FFF7FB]">{{ $codes[$i] }}</td>
                                        @foreach ($row as $j => $val)
                                            <td class="px-4 py-2.5 text-right font-mono {{ $i === $j ? 'font-bold text-signature-pink bg-[#FFF9FC]' : 'text-deep-plum' }}">
                                                {{ number_format((float) $val, 6, ',', '.') }}
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                                <tr class="bg-[#E3F2FD]/65 font-bold text-[#255075]">
                                    <td class="px-4 py-3">Jumlah Kolom (S<sub>j</sub>)</td>
                                    @foreach ($snap['column_sums'] as $sum)
                                        <td class="px-4 py-3 text-right font-mono">{{ number_format((float) $sum, 6, ',', '.') }}</td>
                                    @endforeach
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Step 3 & 4: Normalized Matrix & Priority Weights --}}
                <div class="space-y-3">
                    <h3 class="font-sans text-base font-bold text-deep-plum">
                        Tahap 3 &amp; 4 — Matriks Normalisasi (N<sub>ij</sub> = a<sub>ij</sub> / S<sub>j</sub>) &amp; Bobot Prioritas (W<sub>i</sub>)
                    </h3>
                    <div class="overflow-x-auto rounded-2xl border border-[#F2D5E4]">
                        <table class="min-w-full text-xs sm:text-sm text-left bg-white">
                            <thead class="bg-[#FCEBF4] text-deep-plum font-bold">
                                <tr>
                                    <th class="px-4 py-3 border-b border-[#F2D5E4]">Kriteria</th>
                                    @foreach ($codes as $c)
                                        <th class="px-4 py-3 border-b border-[#F2D5E4] text-right">{{ $c }}</th>
                                    @endforeach
                                    <th class="px-4 py-3 border-b border-[#F2D5E4] text-right text-signature-pink">Bobot Prioritas (W<sub>i</sub>)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-soft-border">
                                @foreach ($snap['normalized_matrix'] as $i => $row)
                                    <tr>
                                        <td class="px-4 py-2.5 font-bold text-deep-plum bg-[#FFF7FB]">{{ $codes[$i] }}</td>
                                        @foreach ($row as $val)
                                            <td class="px-4 py-2.5 text-right font-mono">{{ number_format((float) $val, 8, ',', '.') }}</td>
                                        @endforeach
                                        <td class="px-4 py-2.5 text-right font-mono font-bold text-signature-pink bg-[#FFF4F9]">
                                            {{ number_format((float) $snap['weights'][$i], 8, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                                <tr class="bg-[#FCEBF4]/60 font-bold">
                                    <td colspan="{{ count($codes) + 1 }}" class="px-4 py-3 text-right">Total Bobot (∑W<sub>i</sub>)</td>
                                    <td class="px-4 py-3 text-right font-mono text-signature-pink">{{ number_format((float) $snap['weight_sum'], 8, ',', '.') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Step 5, 6, 7, 8, 9, 10: Weighted Sum, Consistency Vector, Lambda Max, CI, CR --}}
                <div class="space-y-3">
                    <h3 class="font-sans text-base font-bold text-deep-plum">
                        Tahap 5–11 — Weighted Sum Vector (A × W), Consistency Vector, dan Uji Konsistensi
                    </h3>
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                        <div class="lg:col-span-7 overflow-x-auto rounded-2xl border border-[#DCE8F6]">
                            <table class="min-w-full text-xs sm:text-sm text-left bg-white">
                                <thead class="bg-[#EEF7FE] text-[#255075] font-bold">
                                    <tr>
                                        <th class="px-4 py-3 border-b border-[#DCE8F6]">Kriteria</th>
                                        <th class="px-4 py-3 border-b border-[#DCE8F6] text-right">Weighted Sum (A×W)<sub>i</sub></th>
                                        <th class="px-4 py-3 border-b border-[#DCE8F6] text-right">Bobot (W<sub>i</sub>)</th>
                                        <th class="px-4 py-3 border-b border-[#DCE8F6] text-right">Consistency Vector (λ<sub>i</sub>)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-soft-border">
                                    @foreach ($codes as $i => $c)
                                        <tr>
                                            <td class="px-4 py-2.5 font-bold text-deep-plum">{{ $c }}</td>
                                            <td class="px-4 py-2.5 text-right font-mono">{{ number_format((float) $snap['weighted_sum_vector'][$i], 8, ',', '.') }}</td>
                                            <td class="px-4 py-2.5 text-right font-mono">{{ number_format((float) $snap['weights'][$i], 8, ',', '.') }}</td>
                                            <td class="px-4 py-2.5 text-right font-mono font-semibold text-[#255075]">{{ number_format((float) $snap['consistency_vector'][$i], 8, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="lg:col-span-5 bg-[#F4F9FE] rounded-2xl border-2 border-[#C5E3FA] p-5 space-y-3 text-sm">
                            <div class="flex justify-between py-1.5 border-b border-[#D5E9FA]">
                                <span class="text-berry-text">Jumlah Kriteria (n)</span>
                                <strong class="font-mono text-deep-plum">{{ $snap['n'] }}</strong>
                            </div>
                            <div class="flex justify-between py-1.5 border-b border-[#D5E9FA]">
                                <span class="text-berry-text">Estimasi λ<sub>max</sub></span>
                                <strong class="font-mono text-deep-plum">{{ number_format((float) $snap['lambda_max'], 8, ',', '.') }}</strong>
                            </div>
                            <div class="flex justify-between py-1.5 border-b border-[#D5E9FA]">
                                <span class="text-berry-text">Consistency Index (CI)</span>
                                <strong class="font-mono text-deep-plum">{{ number_format((float) $snap['ci'], 8, ',', '.') }}</strong>
                            </div>
                            <div class="flex justify-between py-1.5 border-b border-[#D5E9FA]">
                                <span class="text-berry-text">Random Index (RI, n=5)</span>
                                <strong class="font-mono text-deep-plum">{{ number_format((float) $snap['ri'], 2, ',', '.') }}</strong>
                            </div>
                            <div class="flex justify-between py-2 rounded-xl bg-white px-3 border border-[#C5E3FA]">
                                <span class="font-bold text-[#255075]">Consistency Ratio (CR)</span>
                                <strong class="font-mono text-signature-pink">{{ number_format((float) $snap['cr'], 8, ',', '.') }}</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </section>
@endsection
