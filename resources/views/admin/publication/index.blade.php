@extends('layouts.admin')

@section('title', 'Pengaturan & Publikasi — Admin Cloudie Glow')
@section('heading', '22. Alur Kerja Validasi, Review & Publikasi Rekomendasi Umum')

@section('content')
    <div class="space-y-6">
        {{-- 5-Stage Governance Pipeline --}}
        <div class="bg-white rounded-[22px] border border-[#E4D3E2] p-6 shadow-xs space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-editorial text-2xl font-bold text-deep-plum">Pipeline Publikasi Rekomendasi Umum (AIJ)</h2>
                    <p class="text-xs text-berry-text mt-1">
                        Hasil simulasi <strong>diblokir secara ketat</strong> agar tidak pernah dipublikasikan sebagai rekomendasi resmi sebelum seluruh tahapan validasi terpenuhi.
                    </p>
                </div>
                <span class="px-4 py-1.5 rounded-full text-xs font-bold {{ $readiness['is_published'] ? 'bg-emerald-100 text-emerald-800' : 'bg-[#EEF7FE] text-[#255075] border border-[#C5E3FA]' }}">
                    Status Saat Ini: {{ strtoupper(str_replace('_', ' ', $readiness['current_stage'])) }}
                </span>
            </div>

            {{-- Stepper Cards --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
                <div class="p-4 rounded-2xl border bg-[#FFF9FC] border-[#F3C6DE]">
                    <span class="font-bold text-signature-pink block">Tahap 1 • Draft</span>
                    <p class="text-deep-plum font-semibold mt-1">Dataset {{ $readiness['dataset_version']?->version_code }}</p>
                    <p class="text-berry-text mt-1">{{ $readiness['filled_cells'] }}/{{ $readiness['expected_cells'] }} nilai terisi.</p>
                </div>

                <div class="p-4 rounded-2xl border {{ ($readiness['matrix_complete'] && $readiness['respondents_confirmed'] && $readiness['ahp_consistent']) ? 'bg-emerald-50 border-emerald-200' : 'bg-amber-50 border-amber-200' }}">
                    <span class="font-bold block">Tahap 2 • Validasi</span>
                    <p class="font-semibold mt-1">{{ $readiness['respondents_confirmed'] ? 'N1 & N2 Terkonfirmasi' : 'Cek Status Narasumber' }}</p>
                    <p class="mt-1">{{ $readiness['ahp_consistent'] ? 'CR Konsisten ≤ 0,10' : 'CR Tidak Konsisten' }}</p>
                </div>

                <div class="p-4 rounded-2xl border {{ ! $readiness['needs_recalculation'] ? 'bg-emerald-50 border-emerald-200' : 'bg-amber-50 border-amber-200' }}">
                    <span class="font-bold block">Tahap 3 • Hitung Ulang</span>
                    <p class="font-semibold mt-1">{{ ! $readiness['needs_recalculation'] ? 'Perhitungan Mutakhir' : 'Perlu Hitung Ulang' }}</p>
                    <p class="mt-1">{{ $readiness['not_simulation'] ? 'Data Resmi' : 'Draf / Simulasi' }}</p>
                </div>

                <div class="p-4 rounded-2xl border {{ $readiness['is_reviewed'] ? 'bg-emerald-50 border-emerald-200' : 'bg-gray-50 border-gray-200' }}">
                    <span class="font-bold block">Tahap 4 • Review Admin</span>
                    <p class="font-semibold mt-1">{{ $readiness['is_reviewed'] ? 'Telah Disetujui (Approved)' : 'Belum Direview' }}</p>
                </div>

                <div class="p-4 rounded-2xl border {{ $readiness['is_published'] ? 'bg-emerald-100 border-emerald-300 text-emerald-950' : 'bg-gray-50 border-gray-200' }}">
                    <span class="font-bold block">Tahap 5 • Publish</span>
                    <p class="font-semibold mt-1">{{ $readiness['is_published'] ? 'Aktif di Portal Publik' : 'Belum Dipublikasikan' }}</p>
                </div>
            </div>

            {{-- Blocker List --}}
            @if (! empty($readiness['blockers']))
                <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-950 text-xs space-y-1.5">
                    <p class="font-bold">Syarat yang Masih Menahan Publikasi Resmi:</p>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($readiness['blockers'] as $blocker)
                            <li>{{ $blocker }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Action Buttons --}}
            <div class="pt-3 border-t border-soft-border flex flex-wrap items-center gap-3">
                <form action="{{ route('admin.recalculate-all') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-5 py-2.5 rounded-full bg-[#255075] text-white text-xs font-bold hover:opacity-90 transition">
                        <span data-submit-label>1. Hitung Ulang Semua Pipeline</span>
                    </button>
                </form>

                <form action="{{ route('admin.publication.approve') }}" method="POST">
                    @csrf
                    <button type="submit"
                            @disabled(! $readiness['can_approve_review'])
                            class="px-5 py-2.5 rounded-full text-xs font-bold transition {{ $readiness['can_approve_review'] ? 'bg-[#FCE8F2] text-deep-plum border border-[#E879AE] hover:bg-signature-pink hover:text-white' : 'bg-gray-100 text-gray-400 cursor-not-allowed' }}">
                        <span data-submit-label>2. Review &amp; Setujui Hasil (Approve)</span>
                    </button>
                </form>

                <form action="{{ route('admin.publication.publish') }}" method="POST" data-confirm="1">
                    @csrf
                    <button type="button"
                            @disabled(! $readiness['can_publish'])
                            @click="askConfirm($event, 'Publikasikan hasil Rekomendasi Umum (SAW-AIJ) ke halaman konsumen sekarang?')"
                            class="px-6 py-2.5 rounded-full text-xs font-bold transition {{ $readiness['can_publish'] ? 'bg-signature-pink text-white hover:bg-[#d9629b] shadow-sm' : 'bg-gray-100 text-gray-400 cursor-not-allowed' }}">
                        <span>3. Publikasikan ke Halaman Konsumen</span>
                    </button>
                </form>

                @if ($readiness['is_published'])
                    <form action="{{ route('admin.publication.unpublish') }}" method="POST" data-confirm="1" class="ml-auto">
                        @csrf
                        <button type="button"
                                @click="askConfirm($event, 'Tarik kembali (Unpublish) rekomendasi umum dari halaman konsumen?')"
                                class="px-5 py-2.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold hover:bg-rose-600 hover:text-white transition">
                            Tarik Publikasi (Unpublish)
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection
