@extends('layouts.admin')

@section('title', $session->name . ' — Admin Cloudie Glow')
@section('heading', '9–11. Pembobotan AHP & Agregasi Geometric Mean (AIJ)')

@section('content')
    <div class="space-y-6">
        {{-- Session Tabs --}}
        <div class="bg-white rounded-[22px] border border-[#E4D3E2] p-5 flex flex-wrap items-center justify-between gap-3 shadow-xs">
            <div class="flex flex-wrap gap-2">
                @foreach ($allSessions as $s)
                    <a href="{{ route('admin.ahp.show', $s->session_code) }}"
                       class="px-4 py-2 rounded-full text-xs font-bold border transition {{ $session->session_code === $s->session_code ? 'bg-signature-pink text-white border-signature-pink' : 'bg-[#FFF7FB] text-deep-plum border-[#DECBE2] hover:border-signature-pink' }}">
                        {{ $s->session_code }}
                    </a>
                @endforeach
            </div>

            <form action="{{ route('admin.ahp.recalculate-aij') }}" method="POST">
                @csrf
                <button type="submit" class="px-5 py-2 rounded-full bg-[#255075] text-white text-xs font-bold hover:opacity-90 transition">
                    <span data-submit-label>Hitung Ulang Geometric Mean (AIJ) N1 &amp; N2</span>
                </button>
            </form>
        </div>

        {{-- Header Summary --}}
        <div class="bg-white rounded-[22px] border border-[#E4D3E2] p-6 shadow-xs space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-editorial text-2xl font-bold text-deep-plum">{{ $session->name }}</h2>
                    <p class="text-xs text-berry-text mt-1">{{ $session->notes }}</p>
                </div>
                <div class="flex flex-wrap gap-2 text-xs">
                    <span class="px-3 py-1 rounded-full font-bold {{ $session->is_consistent ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                        CR = {{ $session->cr !== null ? number_format((float) $session->cr, 8, ',', '.') : '-' }} ({{ $session->is_consistent ? 'Konsisten ≤ 0,10' : 'Tidak Konsisten' }})
                    </span>
                    <span class="px-3 py-1 rounded-full font-bold {{ $session->is_simulation ? 'bg-amber-100 text-amber-800' : 'bg-[#E3F2FD] text-[#255075]' }}">
                        {{ $session->is_simulation ? 'Draf Sementara' : 'Data Resmi' }}
                    </span>
                </div>
            </div>

            @if ($session->memberLinks->isNotEmpty())
                <div class="pt-3 border-t border-soft-border text-xs text-[#255075]">
                    <strong>Sesi Anggota AIJ (Geometric Mean):</strong>
                    @foreach ($session->memberLinks as $link)
                        <span class="inline-block ml-2 px-2.5 py-0.5 rounded-full bg-[#EEF7FE] border border-[#C5E3FA] font-semibold">
                            {{ $link->memberSession?->session_code }} (CR: {{ number_format((float) ($link->memberSession?->cr ?? 0), 6, ',', '.') }})
                        </span>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Inconsistency Triad Guidance if CR > 0.10 --}}
        @php $snap = $session->calculation_snapshot; @endphp
        @if (! $session->is_consistent && ! empty($snap['inconsistency_suggestions']['recommended_pairs_to_review']))
            <div class="p-5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-950 text-xs space-y-2">
                <p class="font-bold text-sm">Rekomendasi Peninjauan Inkonsistensi Triad (Tanpa Mengubah Jawaban Otomatis)</p>
                <p>Penilaian ini memiliki CR &gt; 0,10 sehingga diblokir dari perhitungan SAW. Pasangan perbandingan yang paling berkontribusi pada kontradiksi:</p>
                <ul class="list-disc list-inside font-semibold">
                    @foreach ($snap['inconsistency_suggestions']['recommended_pairs_to_review'] as $rec)
                        <li>{{ $rec['left'] }} vs {{ $rec['right'] }} (rasio ketidaksesuaian maks: {{ number_format((float) $rec['max_discrepancy_ratio'], 2, ',', '.') }}x)</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Interactive 10-Pair Saaty Editor (for Individual Sessions Only) --}}
        @if ($session->session_type !== 'aij_combined' && $session->session_type !== 'respondent_original_inconsistent')
            <form action="{{ route('admin.ahp.update', $session->session_code) }}" method="POST" class="bg-white rounded-[22px] border border-[#E4D3E2] p-6 shadow-xs space-y-4">
                @csrf
                @method('PUT')
                <div class="flex items-center justify-between border-b border-soft-border pb-3">
                    <div>
                        <h3 class="font-editorial text-xl font-bold text-deep-plum">10 Perbandingan Berpasangan Skala Saaty (1–9)</h3>
                        <p class="text-xs text-berry-text">Pilih kriteria yang lebih penting atau Sama Penting (1). Sistem otomatis membentuk nilai resiprokal penuh.</p>
                    </div>
                    <button type="submit" class="px-5 py-2 rounded-full bg-signature-pink text-white text-xs font-bold hover:bg-[#d9629b] transition">
                        <span data-submit-label>Simpan &amp; Hitung Ulang AHP</span>
                    </button>
                </div>

                <div class="space-y-2.5 text-xs">
                    @foreach ($upperPairs as $idx => $pair)
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center p-3 rounded-xl bg-[#FFF9FC] border border-[#F2D5E4]">
                            <div class="md:col-span-4 font-bold text-deep-plum">
                                #{{ $pair['number'] }}. {{ $pair['left']->code }} ({{ $pair['left']->name }})
                                <span class="text-signature-pink mx-1">vs</span>
                                {{ $pair['right']->code }} ({{ $pair['right']->name }})
                            </div>

                            <div class="md:col-span-5 flex flex-wrap items-center gap-3">
                                <input type="hidden" name="pairs[{{ $idx }}][left]" value="{{ $pair['left']->code }}">
                                <input type="hidden" name="pairs[{{ $idx }}][right]" value="{{ $pair['right']->code }}">

                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="radio" name="pairs[{{ $idx }}][selected_side]" value="left" @checked($pair['selected_side'] === 'left')>
                                    <span>{{ $pair['left']->code }} lebih penting</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="radio" name="pairs[{{ $idx }}][selected_side]" value="equal" @checked($pair['selected_side'] === 'equal')>
                                    <span>Sama penting (1)</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="radio" name="pairs[{{ $idx }}][selected_side]" value="right" @checked($pair['selected_side'] === 'right')>
                                    <span>{{ $pair['right']->code }} lebih penting</span>
                                </label>
                            </div>

                            <div class="md:col-span-3 flex items-center justify-end gap-2">
                                <label class="font-semibold text-berry-text">Skala:</label>
                                <select name="pairs[{{ $idx }}][scale]" class="px-3 py-1.5 rounded-xl bg-white border border-[#DECBE2] font-mono font-bold">
                                    @for ($s = 1; $s <= 9; $s++)
                                        <option value="{{ $s }}" @selected((int) $pair['saaty_scale'] === $s)>{{ $s }}</option>
                                    @endfor
                                </select>
                            </div>
                        </div>
                    @endforeach
                </div>
            </form>
        @endif

        {{-- Full Step-by-Step Matrices --}}
        @if (is_array($snap))
            @php $codes = $snap['criteria_codes'] ?? ['C1', 'C2', 'C3', 'C4', 'C5']; @endphp
            <div class="bg-white rounded-[22px] border border-[#E4D3E2] p-6 shadow-xs space-y-6">
                <h3 class="font-editorial text-xl font-bold text-deep-plum">Rincian Lengkap Tahapan Matematis AHP</h3>

                <div class="overflow-x-auto rounded-xl border border-[#DCE8F6]">
                    <table class="min-w-full text-xs text-left">
                        <thead class="bg-[#EEF7FE] text-[#255075] font-bold">
                            <tr>
                                <th class="px-4 py-2.5">Matriks Perbandingan</th>
                                @foreach ($codes as $c)
                                    <th class="px-4 py-2.5 text-right">{{ $c }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-soft-border">
                            @foreach ($snap['matrix'] as $i => $row)
                                <tr>
                                    <td class="px-4 py-2 font-bold">{{ $codes[$i] }}</td>
                                    @foreach ($row as $val)
                                        <td class="px-4 py-2 text-right font-mono">{{ number_format((float) $val, 8, ',', '.') }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                            <tr class="bg-[#EEF7FE]/60 font-bold text-[#255075]">
                                <td class="px-4 py-2">Jumlah Kolom</td>
                                @foreach ($snap['column_sums'] as $sum)
                                    <td class="px-4 py-2 text-right font-mono">{{ number_format((float) $sum, 8, ',', '.') }}</td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="overflow-x-auto rounded-xl border border-[#F2D5E4]">
                    <table class="min-w-full text-xs text-left">
                        <thead class="bg-[#FCEBF4] text-deep-plum font-bold">
                            <tr>
                                <th class="px-4 py-2.5">Kriteria</th>
                                @foreach ($codes as $c)
                                    <th class="px-4 py-2.5 text-right">Norm {{ $c }}</th>
                                @endforeach
                                <th class="px-4 py-2.5 text-right text-signature-pink">Bobot (W<sub>i</sub>)</th>
                                <th class="px-4 py-2.5 text-right">Weighted Sum</th>
                                <th class="px-4 py-2.5 text-right">Consistency Vec (λ<sub>i</sub>)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-soft-border">
                            @foreach ($snap['normalized_matrix'] as $i => $row)
                                <tr>
                                    <td class="px-4 py-2 font-bold">{{ $codes[$i] }}</td>
                                    @foreach ($row as $val)
                                        <td class="px-4 py-2 text-right font-mono">{{ number_format((float) $val, 6, ',', '.') }}</td>
                                    @endforeach
                                    <td class="px-4 py-2 text-right font-mono font-bold text-signature-pink">{{ number_format((float) $snap['weights'][$i], 8, ',', '.') }}</td>
                                    <td class="px-4 py-2 text-right font-mono">{{ number_format((float) $snap['weighted_sum_vector'][$i], 8, ',', '.') }}</td>
                                    <td class="px-4 py-2 text-right font-mono font-bold text-[#255075]">{{ number_format((float) $snap['consistency_vector'][$i], 8, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-[#F4F9FE] border border-[#C5E3FA]">
                        <span class="text-berry-text block">λ<sub>max</sub></span>
                        <strong class="font-mono text-sm">{{ number_format((float) $snap['lambda_max'], 8, ',', '.') }}</strong>
                    </div>
                    <div class="p-3 rounded-xl bg-[#F4F9FE] border border-[#C5E3FA]">
                        <span class="text-berry-text block">CI</span>
                        <strong class="font-mono text-sm">{{ number_format((float) $snap['ci'], 8, ',', '.') }}</strong>
                    </div>
                    <div class="p-3 rounded-xl bg-[#F4F9FE] border border-[#C5E3FA]">
                        <span class="text-berry-text block">RI (n={{ $snap['n'] }})</span>
                        <strong class="font-mono text-sm">{{ number_format((float) $snap['ri'], 2, ',', '.') }}</strong>
                    </div>
                    <div class="p-3 rounded-xl bg-[#FFF2F8] border border-[#F3C6DE]">
                        <span class="text-berry-text block">CR</span>
                        <strong class="font-mono text-sm text-signature-pink">{{ number_format((float) $snap['cr'], 8, ',', '.') }}</strong>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
