@extends('layouts.app')

@section('title', 'Rekomendasi Umum Facial Wash Kulit Berminyak — Cloudie Glow')

@section('content')
    <section class="bg-cloudie-hero border-b-2 border-[#DECBE2] py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col lg:flex-row lg:items-end justify-between gap-6">
            <div>
                <span class="inline-block px-3 py-1 rounded-full bg-white border border-[#C5E3FA] text-xs font-bold uppercase tracking-wider text-[#255075]">
                    General Recommendation • AHP + SAW
                </span>
                <h1 class="font-editorial text-3xl sm:text-4xl font-bold text-deep-plum mt-2">
                    Hasil Rekomendasi Umum Facial Wash
                </h1>
                <p class="text-sm text-berry-text mt-2 max-w-2xl">
                    Urutan produk facial wash kulit berminyak berdasarkan penggabungan bobot prioritas Narasumber 1 dan Narasumber 2.
                </p>
            </div>

            {{-- Scenario Switcher (General AIJ + Academic N1 & N2 Comparison) --}}
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('recommendations.general', ['view' => 'general']) }}"
                   class="px-4 py-2 rounded-full text-xs font-bold border transition {{ $selectedTab === 'general' ? 'bg-signature-pink text-white border-signature-pink shadow-xs' : 'bg-white text-deep-plum border-[#D8CBE2]' }}">
                    Rekomendasi Umum (Gabungan)
                </a>
                <a href="{{ route('recommendations.general', ['view' => 'n1']) }}"
                   class="px-4 py-2 rounded-full text-xs font-bold border transition {{ $selectedTab === 'n1' ? 'bg-[#255075] text-white border-[#255075] shadow-xs' : 'bg-white text-[#255075] border-[#C5E3FA]' }}">
                    Pembanding N1
                </a>
                <a href="{{ route('recommendations.general', ['view' => 'n2']) }}"
                   class="px-4 py-2 rounded-full text-xs font-bold border transition {{ $selectedTab === 'n2' ? 'bg-[#255075] text-white border-[#255075] shadow-xs' : 'bg-white text-[#255075] border-[#C5E3FA]' }}">
                    Pembanding N2
                </a>
            </div>
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 space-y-10">
        @if (! $activeSaw)
            <div class="cloudie-frame rounded-[28px] p-12 text-center space-y-4">
                <span class="w-12 h-12 rounded-2xl bg-[#EEF7FE] text-[#255075] flex items-center justify-center mx-auto">
                    <i data-lucide="clock" class="w-6 h-6"></i>
                </span>
                <h2 class="font-editorial text-2xl font-bold text-deep-plum">Rekomendasi Umum Belum Ditayangkan</h2>
                <p class="text-sm text-berry-text max-w-lg mx-auto">
                    Hasil rekomendasi umum sedang dalam peninjauan administrator. Kamu tetap bisa melihat pembanding N1/N2 di atas atau menentukan bobotmu sendiri lewat Find My Match.
                </p>
                <div class="pt-2">
                    <a href="{{ route('find-my-match') }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-signature-pink text-white text-sm font-bold">
                        <i data-lucide="wand-sparkles" class="w-4 h-4"></i>
                        <span>Mulai Find My Match</span>
                    </a>
                </div>
            </div>
        @else
            @php
                $snap = $activeSaw->calculation_snapshot ?? [];
                $weights = $snap['weights'] ?? [];
                $rankings = $snap['rankings'] ?? [];
                $top1 = $rankings[0] ?? null;
                $top3 = array_slice($rankings, 0, 3);

                $dominantCritCode = null;
                $maxW = -1;
                foreach ($weights as $cCode => $wVal) {
                    if ($wVal > $maxW) {
                        $maxW = $wVal;
                        $dominantCritCode = $cCode;
                    }
                }
                $dominantCritModel = $criteria->firstWhere('code', $dominantCritCode);
            @endphp

            {{-- Section N Metadata & Criteria Weights Summary --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-5 cloudie-frame-pink rounded-[26px] p-6 space-y-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#FCE8F2] text-signature-pink">
                            {{ $selectedTab === 'general' ? 'Rekomendasi Umum' : 'Pembanding Akademis ' . strtoupper($selectedTab) }}
                        </span>
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            Konsisten (CR = {{ number_format((float) ($activeSaw->ahpSession?->cr ?? 0), 4, ',', '.') }})
                        </span>
                    </div>

                    <h2 class="font-editorial text-2xl font-bold text-deep-plum">{{ $activeSaw->name }}</h2>

                    <div class="grid grid-cols-2 gap-3 text-xs">
                        <div class="p-3 rounded-xl bg-[#FFF7FB] border border-[#F3C6DE]">
                            <span class="text-berry-text block">Versi Dataset</span>
                            <strong class="text-deep-plum">{{ $activeSaw->datasetVersion?->version_code }}</strong>
                        </div>
                        <div class="p-3 rounded-xl bg-[#F4F9FE] border border-[#C5E3FA]">
                            <span class="text-berry-text block">Produk Dievaluasi</span>
                            <strong class="text-[#255075]">{{ $activeSaw->evaluated_product_count }} produk aktif</strong>
                        </div>
                        <div class="p-3 rounded-xl bg-[#F4F9FE] border border-[#C5E3FA]">
                            <span class="text-berry-text block">Filter Aktif</span>
                            <strong class="text-[#255075]">Seluruh alternatif</strong>
                        </div>
                        <div class="p-3 rounded-xl bg-[#FFF7FB] border border-[#F3C6DE]">
                            <span class="text-berry-text block">Kriteria Dominan</span>
                            <strong class="text-signature-pink">{{ $dominantCritCode }} ({{ $dominantCritModel?->name }})</strong>
                        </div>
                    </div>

                    <p class="text-xs text-berry-text leading-relaxed bg-[#FCFAFE] p-3.5 rounded-xl border border-soft-border">
                        <strong>Catatan:</strong> Skor SAW adalah nilai preferensi relatif berdasarkan model keputusan dan bobot kriteria, bukan persentase kecocokan medis ataupun jaminan kecocokan dermatologis.
                    </p>
                </div>

                <div class="lg:col-span-7 cloudie-frame rounded-[26px] p-6 space-y-4">
                    <h3 class="font-editorial text-xl font-bold text-deep-plum">Bobot Kepentingan Lima Kriteria (AHP)</h3>
                    <div class="space-y-3">
                        @foreach ($criteria as $c)
                            @php
                                $w = (float) ($weights[$c->code] ?? 0);
                                $pct = round($w * 100, 2);
                            @endphp
                            <div>
                                <div class="flex justify-between text-xs font-semibold mb-1">
                                    <span class="text-deep-plum">{{ $c->code }} — {{ $c->name }} <span class="text-berry-text font-normal">({{ ucfirst($c->attribute) }})</span></span>
                                    <span class="font-mono font-bold text-[#255075]">{{ number_format($w, 4, ',', '.') }} ({{ number_format($pct, 2, ',', '.') }}%)</span>
                                </div>
                                <div class="w-full h-2.5 rounded-full bg-[#EEF7FE] overflow-hidden">
                                    <div class="h-full rounded-full {{ $c->code === $dominantCritCode ? 'bg-signature-pink' : 'bg-[#6BA8DC]' }}"
                                         style="width: {{ min(100, $pct * 1.8) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="pt-3 border-t border-soft-border flex flex-wrap gap-2.5">
                        <a href="{{ route('products.compare', ['codes' => array_column($top3, 'code')]) }}"
                           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-signature-pink text-white text-xs font-bold hover:bg-[#d9629b] transition">
                            <i data-lucide="columns-3" class="w-3.5 h-3.5"></i>
                            <span>Bandingkan Top 3 Produk</span>
                        </a>
                        <a href="{{ route('saw.calculations', ['scenario' => $activeSaw->session_code]) }}"
                           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#E3F2FD] text-[#255075] border border-[#BBDDF8] text-xs font-bold">
                            <i data-lucide="calculator" class="w-3.5 h-3.5"></i>
                            <span>Lihat Detail Perhitungan</span>
                        </a>
                        <a href="{{ route('find-my-match') }}"
                           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white text-deep-plum border border-soft-border text-xs font-bold hover:border-signature-pink transition">
                            <i data-lucide="wand-sparkles" class="w-3.5 h-3.5 text-signature-pink"></i>
                            <span>Sesuaikan Bobot Sendiri</span>
                        </a>
                    </div>
                </div>
            </div>

            {{-- Top 1 Spotlight & Top 3 Podium --}}
            @if (! empty($top3))
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-signature-pink">Top 3 Facial Wash</span>
                    <h2 class="font-editorial text-2xl sm:text-3xl font-bold text-deep-plum mt-1 mb-5">
                        Tiga Produk dengan Skor Preferensi Tertinggi
                    </h2>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        @foreach ($top3 as $idx => $tRow)
                            @php
                                $prodModel = $activeSaw->rankingResults->firstWhere('product_code_snapshot', $tRow['code'])?->product;
                                $top3ImageUrl = $prodModel?->resolvedImageUrl();
                            @endphp
                            <div class="{{ $idx === 0 ? 'cloudie-frame-pink ring-2 ring-signature-pink/40' : 'cloudie-frame' }} rounded-[24px] p-6 flex flex-col justify-between gap-4">
                                <div class="space-y-3">
                                    <div class="flex items-center justify-between">
                                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold {{ $idx === 0 ? 'bg-signature-pink text-white' : 'bg-[#E3F2FD] text-[#255075]' }}">
                                            <i data-lucide="crown" class="w-3.5 h-3.5"></i>
                                            <span>Peringkat #{{ $tRow['rank_position'] }}</span>
                                        </span>
                                        <span class="font-mono text-sm font-bold text-deep-plum">
                                            {{ number_format((float) $tRow['preference_score'], 6, ',', '.') }}
                                        </span>
                                    </div>

                                    @if ($top3ImageUrl)
                                        <div class="aspect-square max-h-44 w-full rounded-2xl bg-white border border-[#DCEAF8] p-3 flex items-center justify-center overflow-hidden">
                                            <img src="{{ $top3ImageUrl }}" alt="{{ $tRow['name'] }}" class="w-full h-full object-contain" loading="lazy">
                                        </div>
                                    @endif

                                    <p class="text-xs font-bold uppercase tracking-wider text-signature-pink">{{ $tRow['brand_name'] }}</p>
                                    <h3 class="font-editorial text-xl font-bold text-deep-plum leading-snug">{{ $tRow['name'] }}</h3>
                                    <p class="text-xs text-berry-text leading-relaxed">{{ $tRow['explanation_summary'] }}</p>
                                </div>

                                @if ($prodModel)
                                    <a href="{{ route('products.show', $prodModel->slug) }}"
                                       class="inline-flex items-center justify-center gap-1.5 py-2.5 px-4 rounded-full bg-[#FFF5FA] border border-[#F3C6DE] text-xs font-bold text-deep-plum hover:bg-signature-pink hover:text-white transition">
                                        <span>Lihat Detail Produk</span>
                                        <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                                    </a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Full 30-Product Ranking Table --}}
            <div class="cloudie-frame rounded-[26px] p-6 sm:p-8 space-y-4">
                <h2 class="font-editorial text-2xl font-bold text-deep-plum">Daftar Peringkat Lengkap ({{ count($rankings) }} Produk)</h2>
                <div class="overflow-x-auto rounded-2xl border border-[#DCE8F6]">
                    <table class="min-w-full text-xs sm:text-sm text-left bg-white">
                        <thead class="bg-[#EEF7FE] text-[#255075] font-bold">
                            <tr>
                                <th class="px-4 py-3">Peringkat</th>
                                <th class="px-4 py-3">Kode</th>
                                <th class="px-4 py-3">Nama Produk &amp; Brand</th>
                                <th class="px-4 py-3 text-right">Nilai Preferensi SAW</th>
                                <th class="px-4 py-3">Alasan &amp; Kontribusi Utama</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-soft-border">
                            @foreach ($rankings as $r)
                                <tr class="{{ $r['rank_position'] <= 3 ? 'bg-[#FFF9FC]' : '' }}">
                                    <td class="px-4 py-3 font-bold whitespace-nowrap">
                                        <span class="px-2.5 py-1 rounded-full text-xs {{ $r['rank_position'] === 1 ? 'bg-signature-pink text-white' : ($r['rank_position'] <= 3 ? 'bg-[#FCE8F2] text-deep-plum' : 'bg-[#EEF7FE] text-[#255075]') }}">
                                            #{{ $r['rank_position'] }}{{ !empty($r['is_tied']) ? ' (Seri)' : '' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 font-mono font-bold text-[#255075]">{{ $r['code'] }}</td>
                                    <td class="px-4 py-3">
                                        <p class="font-bold text-deep-plum">{{ $r['name'] }}</p>
                                        <p class="text-xs text-signature-pink font-semibold">{{ $r['brand_name'] }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono font-bold text-deep-plum">
                                        {{ number_format((float) $r['preference_score'], 8, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3 text-xs text-berry-text max-w-sm">
                                        {{ $r['explanation_summary'] }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </section>
@endsection
