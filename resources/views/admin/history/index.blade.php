@extends('layouts.admin')

@section('title', 'Riwayat Perhitungan — Admin Cloudie Glow')
@section('heading', '20. Riwayat Perhitungan & Audit Snapshot')

@section('content')
    <div class="space-y-6">
        {{-- SAW History --}}
        <div class="bg-white rounded-[22px] border border-[#E4D3E2] p-6 shadow-xs space-y-4">
            <h2 class="font-editorial text-xl font-bold text-deep-plum">Riwayat Sesi Perangkingan SAW (Snapshot Imutabel)</h2>
            <div class="overflow-x-auto rounded-xl border border-[#DCE8F6]">
                <table class="min-w-full text-xs text-left">
                    <thead class="bg-[#EEF7FE] text-[#255075] font-bold">
                        <tr>
                            <th class="px-4 py-3">Kode Sesi SAW</th>
                            <th class="px-4 py-3">Dataset &amp; AHP</th>
                            <th class="px-4 py-3">Produk</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Diperbarui</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-soft-border">
                        @foreach ($sawHistory as $saw)
                            <tr>
                                <td class="px-4 py-2.5 font-mono font-bold text-[#255075]">
                                    {{ $saw->session_code }}
                                    <span class="block font-sans font-normal text-deep-plum">{{ $saw->name }}</span>
                                </td>
                                <td class="px-4 py-2.5">
                                    <span class="block font-semibold">{{ $saw->datasetVersion?->version_code }}</span>
                                    <span class="text-berry-text">{{ $saw->ahpSession?->session_code }}</span>
                                </td>
                                <td class="px-4 py-2.5 font-mono font-bold">{{ $saw->evaluated_product_count }}</td>
                                <td class="px-4 py-2.5 space-x-1">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $saw->is_simulation ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                        {{ $saw->is_simulation ? 'Simulasi' : 'Valid' }}
                                    </span>
                                    @if ($saw->is_published)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-signature-pink text-white">Published</span>
                                    @endif
                                    @if ($saw->needs_recalculation)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">Stale</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-berry-text">{{ $saw->updated_at?->format('d M Y H:i') }}</td>
                                <td class="px-4 py-2.5 text-right space-x-1.5 whitespace-nowrap">
                                    <a href="{{ route('admin.history.snapshot', $saw) }}"
                                       class="px-3 py-1 rounded-full bg-[#FCE8F2] text-deep-plum font-bold hover:bg-signature-pink hover:text-white transition">
                                        Lihat Snapshot
                                    </a>
                                    <a href="{{ route('admin.export.saw', [$saw, 'format' => 'xlsx']) }}"
                                       class="px-3 py-1 rounded-full bg-[#EEF7FE] text-[#255075] border border-[#C5E3FA] font-bold">
                                        .XLSX
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div>{{ $sawHistory->links() }}</div>
        </div>

        {{-- AHP History --}}
        <div class="bg-white rounded-[22px] border border-[#E4D3E2] p-6 shadow-xs space-y-4">
            <h2 class="font-editorial text-xl font-bold text-deep-plum">Riwayat Sesi Pembobotan AHP</h2>
            <div class="overflow-x-auto rounded-xl border border-[#DCE8F6]">
                <table class="min-w-full text-xs text-left">
                    <thead class="bg-[#FCEBF4] text-deep-plum font-bold">
                        <tr>
                            <th class="px-4 py-3">Kode Sesi AHP</th>
                            <th class="px-4 py-3">Tipe</th>
                            <th class="px-4 py-3 text-right">CR</th>
                            <th class="px-4 py-3">Konsistensi</th>
                            <th class="px-4 py-3 text-right">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-soft-border">
                        @foreach ($ahpHistory as $ahp)
                            <tr>
                                <td class="px-4 py-2.5 font-mono font-bold text-deep-plum">{{ $ahp->session_code }}</td>
                                <td class="px-4 py-2.5">{{ $ahp->session_type }}</td>
                                <td class="px-4 py-2.5 text-right font-mono">{{ $ahp->cr !== null ? number_format((float) $ahp->cr, 8, ',', '.') : '-' }}</td>
                                <td class="px-4 py-2.5">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $ahp->is_consistent ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $ahp->is_consistent ? 'Konsisten' : 'Tidak Konsisten' }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    <a href="{{ route('admin.ahp.show', $ahp->session_code) }}" class="text-signature-pink font-bold hover:underline">Buka →</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div>{{ $ahpHistory->links() }}</div>
        </div>
    </div>
@endsection
