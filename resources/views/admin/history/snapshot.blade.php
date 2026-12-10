@extends('layouts.admin')

@section('title', 'Snapshot Historis ' . $sawSession->session_code . ' — Admin Cloudie Glow')
@section('heading', '20. Arsip Snapshot Perhitungan: ' . $sawSession->session_code)

@section('content')
    @php $snap = $sawSession->calculation_snapshot ?? []; @endphp
    <div class="space-y-6">
        <div class="bg-white rounded-[22px] border border-[#E4D3E2] p-6 shadow-xs flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-editorial text-2xl font-bold text-deep-plum">{{ $sawSession->name }}</h2>
                <p class="text-xs text-berry-text mt-1">
                    Snapshot dibuat: <strong>{{ $snap['generated_at'] ?? '-' }}</strong> •
                    Dataset: <strong>{{ $snap['dataset_version']['version_code'] ?? '-' }}</strong> •
                    AHP: <strong>{{ $snap['ahp_session']['session_code'] ?? '-' }}</strong>
                </p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('admin.export.saw', [$sawSession, 'format' => 'xlsx']) }}" class="px-4 py-2 rounded-full bg-signature-pink text-white text-xs font-bold">
                    Unduh Snapshot .XLSX
                </a>
                <a href="{{ route('admin.history.index') }}" class="px-4 py-2 rounded-full bg-gray-100 text-deep-plum text-xs font-bold">
                    ← Kembali
                </a>
            </div>
        </div>

        <div class="bg-white rounded-[22px] border border-[#E4D3E2] p-6 shadow-xs overflow-x-auto">
            <table class="min-w-full text-xs text-left">
                <thead class="bg-[#EEF7FE] text-[#255075] font-bold">
                    <tr>
                        <th class="px-4 py-3">Rank</th>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Nama Produk (Saat Snapshot)</th>
                        <th class="px-4 py-3">Brand</th>
                        <th class="px-4 py-3 text-right">Nilai Preferensi (V<sub>i</sub>)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-soft-border">
                    @foreach ($snap['rankings'] ?? [] as $r)
                        <tr>
                            <td class="px-4 py-2 font-bold text-signature-pink">#{{ $r['rank_position'] }}{{ !empty($r['is_tied']) ? ' (Seri)' : '' }}</td>
                            <td class="px-4 py-2 font-mono font-bold text-[#255075]">{{ $r['code'] }}</td>
                            <td class="px-4 py-2 font-semibold text-deep-plum">{{ $r['name'] }}</td>
                            <td class="px-4 py-2 text-berry-text">{{ $r['brand_name'] ?? '-' }}</td>
                            <td class="px-4 py-2 text-right font-mono font-bold">{{ number_format((float) $r['preference_score'], 10, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
