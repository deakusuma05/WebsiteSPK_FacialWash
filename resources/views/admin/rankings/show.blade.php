@extends('layouts.admin')

@section('title', 'Ranking SAW ' . $sawSession->session_code . ' — Admin Cloudie Glow')
@section('heading', '13–15. Hasil Perangkingan SAW (' . $sawSession->session_code . ')')

@section('content')
    <div class="space-y-6">
        <div class="bg-white rounded-[22px] border border-[#E4D3E2] p-5 flex flex-wrap items-center justify-between gap-3 shadow-xs">
            <form action="{{ route('admin.rankings.show', $sawSession->session_code) }}" method="GET" class="flex items-center gap-2">
                <input type="search" name="q" value="{{ $search }}" placeholder="Cari kode / produk / brand..."
                       class="px-3.5 py-2 rounded-xl bg-[#FFF7FB] border border-[#DECBE2] text-xs">
                <button type="submit" class="px-4 py-2 rounded-xl bg-[#255075] text-white text-xs font-bold">Cari</button>
                @if ($search !== '')
                    <a href="{{ route('admin.rankings.show', $sawSession->session_code) }}" class="text-xs text-berry-text underline">Reset</a>
                @endif
            </form>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.export.saw', [$sawSession, 'format' => 'xlsx']) }}"
                   class="px-4 py-2 rounded-full bg-signature-pink text-white text-xs font-bold hover:bg-[#d9629b] transition">
                    Export .XLSX
                </a>
                <a href="{{ route('admin.export.saw', [$sawSession, 'format' => 'csv']) }}"
                   class="px-4 py-2 rounded-full bg-[#EEF7FE] text-[#255075] border border-[#C5E3FA] text-xs font-bold">
                    Export .CSV
                </a>
            </div>
        </div>

        <div class="bg-white rounded-[22px] border border-[#E4D3E2] shadow-xs overflow-hidden">
            @if ($rankings->isEmpty())
                <div class="p-10 text-center text-xs text-berry-text">Tidak ada hasil ranking yang cocok dengan pencarian.</div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm text-left">
                        <thead class="bg-[#EEF7FE] text-[#255075] font-bold">
                            <tr>
                                <th class="px-4 py-3">Peringkat</th>
                                <th class="px-4 py-3">Kode</th>
                                <th class="px-4 py-3">Nama Produk</th>
                                <th class="px-4 py-3">Brand</th>
                                <th class="px-4 py-3 text-right">Nilai Preferensi (V<sub>i</sub>)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-soft-border">
                            @foreach ($rankings as $row)
                                <tr class="{{ $row->rank_position <= 3 ? 'bg-[#FFF7FB]' : '' }}">
                                    <td class="px-4 py-3 font-bold">
                                        <span class="px-2.5 py-0.5 rounded-full text-xs {{ $row->rank_position === 1 ? 'bg-signature-pink text-white' : 'bg-[#EEF7FE] text-[#255075]' }}">
                                            #{{ $row->rank_position }}{{ $row->is_tied ? ' (Seri)' : '' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 font-mono font-bold text-[#255075]">{{ $row->product_code_snapshot }}</td>
                                    <td class="px-4 py-3 font-semibold text-deep-plum">{{ $row->product_name_snapshot }}</td>
                                    <td class="px-4 py-3 text-berry-text">{{ $row->brand_name_snapshot }}</td>
                                    <td class="px-4 py-3 text-right font-mono font-bold text-signature-pink">
                                        {{ number_format((float) $row->preference_score, 10, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-soft-border">{{ $rankings->links() }}</div>
            @endif
        </div>
    </div>
@endsection
