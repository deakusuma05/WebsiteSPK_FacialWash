@extends('layouts.app')

@section('title', 'Ringkasan Hasil Perhitungan AHP — Cloudie Glow')

@section('content')
    @php
        $isConsistent = (bool) ($result['is_consistent'] ?? false);
        $lambdaMax = (float) ($result['lambda_max'] ?? 0.0);
        $ci = (float) ($result['ci'] ?? 0.0);
        $ri = (float) ($result['ri'] ?? 1.12);
        $cr = (float) ($result['cr'] ?? 0.0);
        $weightSum = (float) ($result['weight_sum'] ?? 1.0);
        $sortedCriteria = collect($criteria)->sortBy('rank_order')->values();
        $suggestions = $result['inconsistency_suggestions']['recommended_pairs_to_review'] ?? [];
    @endphp

    <section class="bg-cloudie-hero border-b-2 border-[#DECBE2] py-10 sm:py-12">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div class="space-y-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full bg-white border border-[#C5E3FA] text-xs font-bold uppercase tracking-wider text-[#255075]">
                            <i data-lucide="bar-chart-3" class="w-3.5 h-3.5 text-signature-pink"></i>
                            Ringkasan Hasil AHP
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-xs font-bold border {{ $isConsistent ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">
                            <i data-lucide="{{ $isConsistent ? 'check-circle-2' : 'alert-triangle' }}" class="w-3.5 h-3.5"></i>
                            {{ $isConsistent ? 'Konsisten (CR ≤ 0,10)' : 'Belum Konsisten (CR > 0,10)' }}
                        </span>
                    </div>
                    <h1 class="font-editorial text-3xl sm:text-4xl font-bold text-deep-plum">
                        Prioritas Kriteria &amp; Uji Konsistensi <span class="italic text-signature-pink">AHP</span>
                    </h1>
                    <p class="text-sm text-berry-text max-w-3xl">
                        Hasil perhitungan ini bersifat khusus untuk sesi Anda saat ini{{ $ahpSessionCode ? " ({$ahpSessionCode})" : '' }} dan tidak digabungkan dengan penilaian pengguna lain.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <a href="{{ route('ahp.index') }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-white text-deep-plum border border-soft-border text-xs sm:text-sm font-semibold hover:border-signature-pink hover:text-signature-pink transition">
                        <i data-lucide="pencil" class="w-4 h-4"></i>
                        <span>{{ $isConsistent ? 'Ubah Perbandingan' : 'Perbaiki Perbandingan' }}</span>
                    </a>

                    <form action="{{ route('ahp.reset') }}" method="POST">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-pink-mist text-deep-plum border border-soft-border text-xs sm:text-sm font-semibold hover:border-signature-pink transition cursor-pointer">
                            <i data-lucide="rotate-ccw" class="w-4 h-4 text-signature-pink"></i>
                            <span>Mulai Perhitungan Baru</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 space-y-8">
        @if (session('ahp_notice'))
            <div class="rounded-2xl bg-[#EEF7FE] border border-[#BBDDF8] px-5 py-4 text-sm text-[#255075] flex items-start gap-3">
                <i data-lucide="info" class="w-5 h-5 text-[#3A7BB8] shrink-0 mt-0.5"></i>
                <span>{{ session('ahp_notice') }}</span>
            </div>
        @endif

        @if ($errors->has('saw_gate'))
            <div class="rounded-2xl bg-rose-50 border border-rose-200 px-5 py-4 text-sm text-rose-800 flex items-start gap-3">
                <i data-lucide="shield-alert" class="w-5 h-5 text-rose-600 shrink-0 mt-0.5"></i>
                <span>{{ $errors->first('saw_gate') }}</span>
            </div>
        @endif

        {{-- Consistency Decision Banner --}}
        @if ($isConsistent)
            <div class="rounded-[24px] bg-emerald-50/90 border border-emerald-200 p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-start gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-white border border-emerald-200 text-emerald-600 flex items-center justify-center shrink-0">
                        <i data-lucide="shield-check" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <h2 class="font-sans text-base sm:text-lg font-bold text-emerald-900">
                            Matriks Perbandingan Konsisten (CR = {{ number_format($cr, 6, ',', '.') }} ≤ 0,10)
                        </h2>
                        <p class="text-xs sm:text-sm text-emerald-800 mt-1 leading-relaxed">
                            Bobot prioritas lima kriteria telah tersimpan untuk sesi Anda dan valid untuk diteruskan ke tahap perhitungan <strong>Simple Additive Weighting (SAW)</strong>.
                        </p>
                    </div>
                </div>

                <form action="{{ route('saw.calculate') }}" method="POST" class="shrink-0">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-signature-pink text-white text-xs sm:text-sm font-semibold shadow-[0_10px_24px_-6px_rgba(232,121,174,0.65)] hover:bg-[#d9629b] transition cursor-pointer">
                        <i data-lucide="sparkles" class="w-4 h-4"></i>
                        <span>Hitung Rekomendasi SAW</span>
                    </button>
                </form>
            </div>
        @else
            <div class="rounded-[24px] bg-rose-50/95 border border-rose-200 p-6 space-y-4">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex items-start gap-3.5">
                        <div class="w-11 h-11 rounded-2xl bg-white border border-rose-200 text-rose-600 flex items-center justify-center shrink-0">
                            <i data-lucide="alert-octagon" class="w-6 h-6"></i>
                        </div>
                        <div>
                            <h2 class="font-sans text-base sm:text-lg font-bold text-rose-900">
                                Penilaian Belum Konsisten (CR = {{ number_format($cr, 6, ',', '.') }} &gt; 0,10)
                            </h2>
                            <p class="text-xs sm:text-sm text-rose-800 mt-1 leading-relaxed">
                                Nilai Consistency Ratio melebihi batas maksimal 0,10 sehingga bobot ini belum dapat dilanjutkan ke perhitungan SAW. Silakan perbaiki satu atau beberapa pasangan perbandingan lalu hitung ulang AHP.
                            </p>
                        </div>
                    </div>

                    <a href="{{ route('ahp.index') }}"
                       class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-full bg-rose-600 text-white text-xs sm:text-sm font-semibold hover:bg-rose-700 transition shrink-0">
                        <i data-lucide="pencil-line" class="w-4 h-4"></i>
                        <span>Perbaiki 10 Perbandingan</span>
                    </a>
                </div>

                @if (! empty($suggestions))
                    <div class="rounded-2xl bg-white/90 border border-rose-200 p-4 space-y-2">
                        <p class="text-xs font-bold uppercase tracking-wide text-rose-800">
                            Saran Pasangan yang Paling Berpotensi Menurunkan CR (Jawaban tidak diubah otomatis):
                        </p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($suggestions as $item)
                                <span class="px-3 py-1.5 rounded-full bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-900">
                                    {{ $item['left'] }} vs {{ $item['right'] }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- Metric Cards: Lambda Max, CI, CR, Consistency Status --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
            <div class="cloudie-frame-pink rounded-[22px] p-5">
                <span class="text-xs font-bold text-berry-text block">Lambda Maksimum (λ<sub>max</sub>)</span>
                <p class="font-editorial text-2xl sm:text-3xl font-bold text-deep-plum mt-2">
                    {{ number_format($lambdaMax, 6, ',', '.') }}
                </p>
                <span class="text-[11px] text-berry-text mt-1 block">n = 5 kriteria</span>
            </div>

            <div class="cloudie-frame rounded-[22px] p-5">
                <span class="text-xs font-bold text-[#255075] block">Consistency Index (CI)</span>
                <p class="font-editorial text-2xl sm:text-3xl font-bold text-deep-plum mt-2">
                    {{ number_format($ci, 6, ',', '.') }}
                </p>
                <span class="text-[11px] text-berry-text mt-1 block">(λ<sub>max</sub> − 5) / 4</span>
            </div>

            <div class="cloudie-frame-pink rounded-[22px] p-5">
                <span class="text-xs font-bold text-berry-text block">Consistency Ratio (CR)</span>
                <p class="font-editorial text-2xl sm:text-3xl font-bold {{ $isConsistent ? 'text-emerald-700' : 'text-rose-700' }} mt-2">
                    {{ number_format($cr, 6, ',', '.') }}
                </p>
                <span class="text-[11px] text-berry-text mt-1 block">CI / RI (RI = {{ number_format($ri, 2, ',', '.') }})</span>
            </div>

            <div class="cloudie-frame rounded-[22px] p-5">
                <span class="text-xs font-bold text-[#255075] block">Status Konsistensi</span>
                <p class="font-editorial text-2xl font-bold {{ $isConsistent ? 'text-emerald-700' : 'text-rose-700' }} mt-2">
                    {{ $isConsistent ? 'Konsisten' : 'Tidak Konsisten' }}
                </p>
                <span class="text-[11px] text-berry-text mt-1 block">Batas standar CR ≤ 0,10</span>
            </div>
        </div>

        {{-- Priority Weights & Visualization --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-7">
            <div class="lg:col-span-7 cloudie-frame rounded-[26px] p-6 sm:p-8 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-soft-border pb-4">
                    <div>
                        <h2 class="font-editorial text-2xl font-bold text-deep-plum">Bobot Prioritas Lima Kriteria</h2>
                        <p class="text-xs text-berry-text mt-0.5">Diurutkan dari prioritas tertinggi hingga terendah.</p>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-[#EEF7FE] border border-[#BBDDF8] text-xs font-bold text-[#255075]">
                        Total Bobot: {{ number_format($weightSum, 6, ',', '.') }}
                    </span>
                </div>

                <div class="space-y-4">
                    @foreach ($sortedCriteria as $row)
                        @php
                            $pct = (float) $row['percentage'];
                            $isTop = $row['rank_order'] === 1;
                        @endphp
                        <div class="p-4 rounded-2xl border {{ $isTop ? 'bg-[#FFF5FA] border-[#F4CFE2]' : 'bg-white border-soft-border' }} space-y-2.5">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-7 h-7 rounded-xl flex items-center justify-center text-xs font-bold {{ $isTop ? 'bg-signature-pink text-white' : 'bg-pink-mist text-berry-text border border-soft-border' }}">
                                        #{{ $row['rank_order'] }}
                                    </span>
                                    <div>
                                        <span class="text-xs font-bold text-signature-pink">{{ $row['code'] }}</span>
                                        <h3 class="font-sans text-sm sm:text-base font-bold text-deep-plum leading-tight">
                                            {{ $row['name'] }}
                                        </h3>
                                    </div>
                                </div>

                                <div class="text-right">
                                    <span class="text-sm sm:text-base font-bold text-deep-plum block">
                                        {{ number_format($pct, 2, ',', '.') }}%
                                    </span>
                                    <span class="text-[11px] font-mono text-berry-text">
                                        {{ number_format((float) $row['weight'], 6, ',', '.') }}
                                    </span>
                                </div>
                            </div>

                            <div class="w-full h-3 rounded-full bg-[#F4ECF3] overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-500 {{ $isTop ? 'bg-gradient-to-r from-[#E879AE] to-[#F39BC4]' : 'bg-gradient-to-r from-[#8EC5F3] to-[#C5E3FA]' }}"
                                     style="width: {{ max(2, min(100, $pct)) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="lg:col-span-5 space-y-6">
                <div class="cloudie-frame-pink rounded-[26px] p-6 space-y-4">
                    <h2 class="font-editorial text-xl font-bold text-deep-plum">Visualisasi Bobot Kriteria</h2>
                    <div class="relative h-64">
                        <canvas id="ahpWeightsChart" aria-label="Diagram bobot prioritas kriteria AHP"></canvas>
                    </div>
                </div>

                {{-- Next Step Action Card (SAW Engine Integration) --}}
                <div class="cloudie-frame rounded-[26px] p-6 space-y-4">
                    <span class="px-3 py-1 rounded-full text-[11px] font-bold {{ $isConsistent ? 'bg-[#EEF7FE] text-[#255075] border border-[#BBDDF8]' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                        Tahap Berikutnya • SAW Engine
                    </span>
                    <h3 class="font-editorial text-xl font-bold text-deep-plum">
                        {{ $isConsistent ? 'Siap Lanjut ke Perangkingan SAW' : 'Perangkingan SAW Belum Diizinkan' }}
                    </h3>
                    <p class="text-xs sm:text-sm text-berry-text leading-relaxed">
                        @if ($isConsistent)
                            Bobot prioritas Anda sudah konsisten dan tersimpan dalam sesi ini. Klik tombol di bawah untuk menormalisasi 30 produk facial wash dan memperoleh peringkat rekomendasi SAW Anda.
                        @else
                            Sesuai aturan AHP, perhitungan SAW tidak boleh menggunakan bobot dari matriks dengan CR &gt; 0,10. Silakan perbaiki perbandingan terlebih dahulu.
                        @endif
                    </p>
                    @if ($isConsistent)
                        <form action="{{ route('saw.calculate') }}" method="POST">
                            @csrf
                            <button type="submit"
                                    class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-full bg-[#255075] text-white text-xs sm:text-sm font-semibold hover:bg-[#1c3e5c] transition cursor-pointer">
                                <i data-lucide="list-ordered" class="w-4 h-4"></i>
                                <span>Jalankan Perhitungan &amp; Ranking SAW (30 Produk)</span>
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        {{-- Concise Summary of User's 10 Submitted Pairs --}}
        <div class="cloudie-frame rounded-[26px] p-6 sm:p-8 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-editorial text-xl sm:text-2xl font-bold text-deep-plum">Ringkasan 10 Perbandingan yang Anda Masukkan</h2>
                <span class="text-xs text-berry-text">Nilai kebalikan (resiprokal) dibentuk otomatis oleh AhpService</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach ($result['pairs'] as $pair)
                    <div class="p-3.5 rounded-2xl bg-[#FFF9FC] border border-soft-border flex items-center justify-between gap-3 text-xs sm:text-sm">
                        <div>
                            <span class="font-bold text-deep-plum">{{ $pair['left'] }} ({{ $pair['left_name'] }})</span>
                            <span class="text-berry-text mx-1">vs</span>
                            <span class="font-bold text-deep-plum">{{ $pair['right'] }} ({{ $pair['right_name'] }})</span>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-white border border-[#F4CFE2] text-xs font-bold text-signature-pink shrink-0">
                            @if ($pair['selected_side'] === 'equal')
                                Sama (1)
                            @elseif ($pair['selected_side'] === 'left')
                                {{ $pair['left'] }} ({{ $pair['scale'] }})
                            @else
                                {{ $pair['right'] }} ({{ $pair['scale'] }})
                            @endif
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const canvas = document.getElementById('ahpWeightsChart');
            if (!canvas || typeof window.Chart === 'undefined') return;

            const labels = @js(collect($criteria)->map(fn ($c) => $c['code'] . ' • ' . $c['name'])->values());
            const values = @js(collect($criteria)->map(fn ($c) => round((float) $c['percentage'], 2))->values());

            new window.Chart(canvas, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Bobot Prioritas (%)',
                        data: values,
                        backgroundColor: [
                            'rgba(232, 121, 174, 0.85)',
                            'rgba(142, 197, 243, 0.85)',
                            'rgba(248, 200, 220, 0.90)',
                            'rgba(197, 227, 250, 0.90)',
                            'rgba(229, 221, 248, 0.90)'
                        ],
                        borderColor: [
                            '#E879AE',
                            '#4A8BC2',
                            '#E879AE',
                            '#4A8BC2',
                            '#794861'
                        ],
                        borderWidth: 1.5,
                        borderRadius: 10
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => ` ${ctx.parsed.x.toFixed(2)}%`
                            }
                        }
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            max: 100,
                            ticks: {
                                callback: (v) => `${v}%`
                            }
                        }
                    }
                }
            });
        });
    </script>
@endsection
