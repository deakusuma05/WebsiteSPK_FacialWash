@extends('layouts.admin')

@section('title', 'Dashboard Administrator — Cloudie Glow SPK')
@section('heading', 'Dashboard & Ringkasan Sistem SPK')

@section('content')
    <div class="space-y-7">
        {{-- Recalculation / Governance Status Banner --}}
        @if ($readiness['needs_recalculation'])
            <div class="p-4 rounded-2xl bg-amber-50 border border-amber-300 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3">
                    <i data-lucide="refresh-cw" class="w-5 h-5 text-amber-600 shrink-0 mt-0.5"></i>
                    <div class="text-xs sm:text-sm text-amber-950">
                        <p class="font-bold">Perubahan Data Terdeteksi — Perlu Perhitungan Ulang</p>
                        <p class="text-amber-800 mt-0.5">Data produk, matriks keputusan, atau perbandingan AHP telah berubah sejak perhitungan terakhir. Snapshot lama tetap utuh; klik Hitung Ulang untuk memperbarui hasil.</p>
                    </div>
                </div>
                <form action="{{ route('admin.recalculate-all') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-full bg-amber-600 text-white text-xs font-bold hover:bg-amber-700 transition shrink-0">
                        <span data-submit-label>Hitung Ulang Sekarang</span>
                    </button>
                </form>
            </div>
        @endif

        {{-- Top KPI Cards (100% Live Database Figures) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
            <div class="cloudie-frame-pink rounded-[22px] p-5">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-bold text-berry-text">Master Produk &amp; Brand</span>
                    <span class="w-9 h-9 rounded-xl bg-[#FCE8F2] text-signature-pink flex items-center justify-center">
                        <i data-lucide="package" class="w-4 h-4"></i>
                    </span>
                </div>
                <p class="font-editorial text-3xl font-bold text-deep-plum">{{ $summaryCounts['products_active'] }} <span class="text-sm font-sans font-normal text-berry-text">/ {{ $summaryCounts['products_total'] }} produk</span></p>
                <p class="text-xs text-berry-text mt-1">{{ $summaryCounts['brands_total'] }} brand terdaftar • {{ $verificationCounts['with_actual_price'] }} memiliki harga Rp/100ml</p>
            </div>

            <div class="cloudie-frame rounded-[22px] p-5">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-bold text-[#255075]">Kelengkapan Matriks Keputusan</span>
                    <span class="w-9 h-9 rounded-xl bg-[#E3F2FD] text-[#255075] flex items-center justify-center">
                        <i data-lucide="grid-3x3" class="w-4 h-4"></i>
                    </span>
                </div>
                <p class="font-editorial text-3xl font-bold text-deep-plum">
                    {{ $readiness['filled_cells'] }} <span class="text-sm font-sans font-normal text-berry-text">/ {{ $readiness['expected_cells'] }} nilai</span>
                </p>
                <div class="mt-2 w-full h-2 rounded-full bg-[#EEF7FE] overflow-hidden">
                    <div class="h-full bg-signature-pink rounded-full" style="width: {{ min(100, $readiness['completeness_percentage']) }}%"></div>
                </div>
                <p class="text-[11px] text-[#255075] font-semibold mt-1">{{ $readiness['completeness_percentage'] }}% lengkap ({{ $readiness['dataset_version']?->version_code }})</p>
            </div>

            <div class="cloudie-frame-pink rounded-[22px] p-5">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-bold text-berry-text">Konsistensi AHP (CR ≤ 0,10)</span>
                    <span class="w-9 h-9 rounded-xl bg-[#FCE8F2] text-signature-pink flex items-center justify-center">
                        <i data-lucide="scale" class="w-4 h-4"></i>
                    </span>
                </div>
                @php $aijCr = $ahpSessions->get('AHP-AIJ-COMBINED-SIM')?->cr; @endphp
                <p class="font-editorial text-2xl font-bold text-deep-plum font-mono">
                    {{ $aijCr !== null ? number_format((float) $aijCr, 6, ',', '.') : '-' }}
                </p>
                <p class="text-xs mt-1 {{ $readiness['ahp_consistent'] ? 'text-emerald-700 font-semibold' : 'text-rose-700 font-semibold' }}">
                    N1: {{ number_format((float) ($ahpSessions->get('AHP-N1-ORIGINAL')?->cr ?? 0), 4, ',', '.') }} •
                    N2: {{ number_format((float) ($ahpSessions->get('AHP-N2-REVISED')?->cr ?? 0), 4, ',', '.') }}
                </p>
            </div>

            <div class="cloudie-frame rounded-[22px] p-5">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-bold text-[#255075]">Status Publikasi Umum</span>
                    <span class="w-9 h-9 rounded-xl bg-[#E3F2FD] text-[#255075] flex items-center justify-center">
                        <i data-lucide="shield-check" class="w-4 h-4"></i>
                    </span>
                </div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold {{ $readiness['is_published'] ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                    {{ $readiness['is_published'] ? 'Sudah Tayang di Publik' : 'Belum Ditayangkan' }}
                </span>
                <p class="text-xs text-berry-text mt-2">
                    Narasumber terkonfirmasi: <strong>{{ $summaryCounts['respondents_confirmed'] }}/{{ $summaryCounts['respondents_total'] }}</strong>
                </p>
            </div>
        </div>

        {{-- Governance & Dataset Verification Status Row --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 bg-white rounded-[22px] border border-[#E4D3E2] p-6 space-y-4 shadow-xs">
                <div class="flex items-center justify-between">
                    <h2 class="font-editorial text-xl font-bold text-deep-plum">Checklist Alur Kerja (Draft → Publish)</h2>
                    <a href="{{ route('admin.publication.index') }}" class="text-xs font-bold text-signature-pink hover:underline">Kelola Publikasi →</a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div class="p-3.5 rounded-xl border {{ $readiness['matrix_complete'] ? 'bg-emerald-50/70 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900' }}">
                        <p class="font-bold">1. Kelengkapan Matriks ({{ $readiness['filled_cells'] }}/{{ $readiness['expected_cells'] }})</p>
                        <p class="mt-0.5 opacity-85">{{ $readiness['matrix_complete'] ? 'Seluruh sel alternatif × kriteria terisi.' : 'Masih ada nilai matriks yang kosong.' }}</p>
                    </div>
                    <div class="p-3.5 rounded-xl border {{ $readiness['ahp_consistent'] ? 'bg-emerald-50/70 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900' }}">
                        <p class="font-bold">2. Konsistensi AHP (CR ≤ 0,10)</p>
                        <p class="mt-0.5 opacity-85">{{ $readiness['ahp_consistent'] ? 'N1, N2, dan AIJ konsisten secara matematis.' : 'Periksa perbandingan berpasangan.' }}</p>
                    </div>
                    <div class="p-3.5 rounded-xl border {{ $readiness['respondents_confirmed'] ? 'bg-emerald-50/70 border-emerald-200 text-emerald-900' : 'bg-amber-50 border-amber-200 text-amber-900' }}">
                        <p class="font-bold">3. Status Data Narasumber</p>
                        <p class="mt-0.5 opacity-85">{{ $readiness['respondents_confirmed'] ? 'Data N1 dan N2 sudah terkonfirmasi.' : 'Masih ada narasumber yang perlu dicek.' }}</p>
                    </div>
                    <div class="p-3.5 rounded-xl border {{ $readiness['is_published'] ? 'bg-emerald-50/70 border-emerald-200 text-emerald-900' : 'bg-[#EEF7FE] border-[#C5E3FA] text-[#255075]' }}">
                        <p class="font-bold">4. Review &amp; Publikasi Resmi</p>
                        <p class="mt-0.5 opacity-85">Tahap saat ini: <strong>{{ strtoupper(str_replace('_', ' ', $readiness['current_stage'])) }}</strong></p>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-5 bg-white rounded-[22px] border border-[#E4D3E2] p-6 space-y-4 shadow-xs">
                <div class="flex items-center justify-between">
                    <h2 class="font-editorial text-xl font-bold text-deep-plum">Status Verifikasi Dataset</h2>
                    <a href="{{ route('admin.data-sources.index') }}" class="text-xs font-bold text-[#255075] hover:underline">{{ $summaryCounts['data_sources_total'] }} Sumber Data →</a>
                </div>
                <div class="space-y-2.5 text-xs">
                    <div class="flex items-center justify-between p-3 rounded-xl bg-emerald-50/70 border border-emerald-200">
                        <span class="font-semibold text-emerald-900">Data Lengkap Terverifikasi</span>
                        <strong class="font-mono text-sm text-emerald-800">{{ $verificationCounts['verified'] }}</strong>
                    </div>
                    <div class="flex items-center justify-between p-3 rounded-xl bg-amber-50/80 border border-amber-200">
                        <span class="font-semibold text-amber-900">Data Dasar Workbook (Harga Rp menyusul)</span>
                        <strong class="font-mono text-sm text-amber-800">{{ $verificationCounts['partial'] }}</strong>
                    </div>
                    <div class="flex items-center justify-between p-3 rounded-xl bg-gray-50 border border-gray-200">
                        <span class="font-semibold text-gray-800">Belum Dicek</span>
                        <strong class="font-mono text-sm text-gray-800">{{ $verificationCounts['unverified'] }}</strong>
                    </div>
                    <div class="flex items-center justify-between p-3 rounded-xl bg-[#FFF2F8] border border-[#F3C6DE]">
                        <span class="font-semibold text-deep-plum">Rubrik Skala Berstatus Draf</span>
                        <strong class="font-mono text-sm text-signature-pink">{{ $summaryCounts['draft_rubrics'] }} / {{ $summaryCounts['criteria_total'] }}</strong>
                    </div>
                </div>
            </div>
        </div>

        {{-- Live Chart.js Visualizations --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-[22px] border border-[#E4D3E2] p-6 shadow-xs">
                <h2 class="font-editorial text-lg font-bold text-deep-plum mb-1">Distribusi Bobot Kriteria AHP (N1 vs N2 vs AIJ)</h2>
                <p class="text-xs text-berry-text mb-4">Perbandingan bobot prioritas aktual dari database.</p>
                <div class="h-64">
                    <canvas id="ahpWeightsChart"></canvas>
                </div>
            </div>

            <div class="bg-white rounded-[22px] border border-[#E4D3E2] p-6 shadow-xs">
                <h2 class="font-editorial text-lg font-bold text-deep-plum mb-1">Top 10 Skor Preferensi SAW (Gabungan AIJ)</h2>
                <p class="text-xs text-berry-text mb-4">10 produk dengan nilai preferensi tertinggi pada gabungan N1 &amp; N2.</p>
                <div class="h-64">
                    <canvas id="sawTopChart"></canvas>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!window.Chart) return;

    const wCtx = document.getElementById('ahpWeightsChart');
    if (wCtx) {
        new window.Chart(wCtx, {
            type: 'bar',
            data: {
                labels: @json($weightChart['labels']),
                datasets: [
                    { label: 'N1 (Asli)', data: @json($weightChart['n1']), backgroundColor: '#F8C8DC', borderRadius: 6 },
                    { label: 'N2 (Revisi)', data: @json($weightChart['n2']), backgroundColor: '#C5E3FA', borderRadius: 6 },
                    { label: 'Gabungan AIJ', data: @json($weightChart['aij']), backgroundColor: '#E879AE', borderRadius: 6 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true, max: 0.5 } }
            }
        });
    }

    const sCtx = document.getElementById('sawTopChart');
    if (sCtx) {
        new window.Chart(sCtx, {
            type: 'bar',
            data: {
                labels: @json($topChart['labels']),
                datasets: [{
                    label: 'Nilai Preferensi SAW (Vi)',
                    data: @json($topChart['scores']),
                    backgroundColor: '#E879AE',
                    borderRadius: 6
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                scales: { x: { min: 0.5, max: 1.0 } }
            }
        });
    }
});
</script>
@endpush
