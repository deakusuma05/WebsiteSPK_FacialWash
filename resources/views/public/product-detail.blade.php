@extends('layouts.app')

@section('title', $product->name . ' — Cloudie Glow')

@section('content')
    <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 space-y-8">
        <nav class="text-xs text-berry-text flex items-center gap-2" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-signature-pink">Home</a>
            <span>/</span>
            <a href="{{ route('discover') }}" class="hover:text-signature-pink">Katalog</a>
            <span>/</span>
            <span class="text-deep-plum font-semibold truncate">{{ $product->name }}</span>
        </nav>

        <div class="cloudie-frame rounded-[28px] p-6 sm:p-10 grid grid-cols-1 lg:grid-cols-12 gap-8">
            @php
                $c2Eval = $product->evaluations->first(fn ($ev) => $ev->criterion?->code === 'C2');
                $c5Eval = $product->evaluations->first(fn ($ev) => $ev->criterion?->code === 'C5');
                $c2Score = $c2Eval?->score;
                $c5Score = $c5Eval?->score ?? 4;
                $priceCategory = match ($c2Score) {
                    1 => 'Di bawah Rp25.000 / 100 ml',
                    2 => 'Rp25.000 – Rp49.999 / 100 ml',
                    3 => 'Rp50.000 – Rp74.999 / 100 ml',
                    4 => 'Rp75.000 – Rp99.999 / 100 ml',
                    5 => 'Rp100.000 ke atas / 100 ml',
                    default => 'Belum tersedia',
                };
                $detailFallbackImg = match (true) {
                    $c5Score >= 4 => asset('images/textures/gel-cleanser.jpg'),
                    $c5Score === 3 => asset('images/textures/foam-cleanser.jpg'),
                    default => asset('images/textures/cream-cleanser.jpg'),
                };
                $resolvedImageUrl = $product->resolvedImageUrl();
            @endphp

            {{-- Product Photo Box --}}
            <div class="lg:col-span-5 bg-white rounded-[22px] border-2 border-[#C5E3FA] aspect-square flex flex-col items-center justify-center p-6 relative overflow-hidden shadow-inner">
                <span class="absolute top-4 left-4 z-10 px-3 py-1 rounded-full text-xs font-bold bg-[#E3F2FD] text-[#255075] border border-[#BBDDF8]">
                    Kode {{ $product->code }}
                </span>

                @if ($productRankRow)
                    <span class="absolute top-4 right-4 z-10 px-3 py-1 rounded-full text-xs font-bold bg-signature-pink text-white shadow-xs">
                        Peringkat #{{ $productRankRow->rank_position }}
                    </span>
                @endif

                @if ($resolvedImageUrl)
                    <img src="{{ $resolvedImageUrl }}" alt="{{ $product->name }}" class="w-full h-full object-contain">
                @else
                    <img src="{{ $detailFallbackImg }}" alt="Ilustrasi tekstur {{ $product->name }}" class="w-full h-full object-contain">
                    <span class="absolute bottom-3 inset-x-4 text-center py-1.5 px-3 rounded-full bg-white/95 border border-[#DECBE2] text-[11px] text-berry-text font-medium shadow-xs">
                        Ilustrasi tekstur produk
                    </span>
                @endif
            </div>

            {{-- Product Information & Matrix Scores --}}
            <div class="lg:col-span-7 space-y-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <a href="{{ route('discover', ['brand' => $product->brand?->slug]) }}"
                           class="text-xs font-bold uppercase tracking-wider text-signature-pink hover:underline">
                            {{ $product->brand?->name }}
                        </a>
                        <h1 class="font-editorial text-2xl sm:text-3xl font-bold text-deep-plum mt-1">
                            {{ $product->name }}
                        </h1>
                    </div>
                    <a href="{{ route('products.compare', ['codes' => [$product->code, 'A27', 'A6']]) }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#E3F2FD] text-[#255075] border border-[#BBDDF8] text-xs font-bold hover:bg-signature-pink hover:text-white hover:border-signature-pink transition">
                        <i data-lucide="columns-3" class="w-3.5 h-3.5"></i>
                        <span>Bandingkan Produk</span>
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-xs">
                    <div class="p-3.5 rounded-2xl bg-[#FFF5FA] border border-[#F3C6DE]">
                        <span class="text-berry-text block mb-0.5">Informasi Harga</span>
                        <strong class="text-deep-plum text-sm block">
                            @if ($product->hasVerifiedPricePer100Ml())
                                Rp{{ number_format((float) $product->price_per_100ml_idr, 0, ',', '.') }} / 100 ml
                            @else
                                Kisaran {{ $priceCategory }}
                            @endif
                        </strong>
                        @if (! $product->hasVerifiedPricePer100Ml())
                            <span class="text-[11px] text-berry-text">Nominal harga satuan kemasan belum dicantumkan di data awal.</span>
                        @endif
                    </div>

                    <div class="p-3.5 rounded-2xl bg-[#F4F9FE] border border-[#C5E3FA]">
                        <span class="text-berry-text block mb-0.5">Sasaran Jenis Kulit (C1)</span>
                        <strong class="text-deep-plum text-sm">{{ $product->skin_type_claim ?? 'Belum dicantumkan' }}</strong>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-[#F4F9FE] border border-[#C5E3FA]">
                        <span class="text-berry-text block mb-0.5">Kandungan Aktif</span>
                        <strong class="text-deep-plum text-sm">{{ $product->active_ingredients_verified ?? 'Mengikuti penilaian kelompok bahan aktif C3' }}</strong>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-[#FFF5FA] border border-[#F3C6DE]">
                        <span class="text-berry-text block mb-0.5">Tekstur Pembersih (C5)</span>
                        <strong class="text-deep-plum text-sm">{{ $product->texture_label ?? 'Belum dicantumkan' }}</strong>
                    </div>
                </div>

                {{-- C1-C5 Decision Matrix Scores --}}
                <div>
                    <h2 class="font-sans text-sm font-bold text-deep-plum mb-3">
                        Skor Penilaian Kriteria ({{ $datasetVersion?->version_code }})
                    </h2>
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5">
                        @foreach ($product->evaluations->sortBy(fn ($e) => $e->criterion?->display_order) as $eval)
                            <div class="p-3 rounded-2xl bg-white border border-[#DECBE2] text-center shadow-2xs">
                                <span class="text-[11px] font-bold text-signature-pink block">{{ $eval->criterion?->code }}</span>
                                <span class="font-editorial text-2xl font-bold text-deep-plum block my-0.5">{{ $eval->score }}</span>
                                <span class="text-[10px] text-berry-text block truncate" title="{{ $eval->criterion?->name }}">
                                    {{ $eval->criterion?->name }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Live Recommendation Result by Selected Session --}}
                @if ($selectedSawSession && $productRankRow)
                    <div class="p-5 rounded-2xl bg-gradient-to-r from-[#FFF5FA] to-[#EEF7FE] border border-[#C5E3FA] space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="text-[11px] font-bold uppercase tracking-wider text-[#255075]">Hasil Perhitungan SAW</span>
                                <h3 class="font-editorial text-lg font-bold text-deep-plum">
                                    Peringkat #{{ $productRankRow->rank_position }}{{ $productRankRow->is_tied ? ' (Seri)' : '' }} • Skor {{ number_format((float) $productRankRow->preference_score, 6, ',', '.') }}
                                </h3>
                            </div>
                            <div class="flex flex-wrap gap-1.5 text-[11px]">
                                @foreach ([
                                    'SAW-AIJ-COMBINED-SIM' => 'Gabungan',
                                    'SAW-N1-BASELINE' => 'N1',
                                    'SAW-N2-BASELINE' => 'N2',
                                ] as $sCode => $sLbl)
                                    @if ($availableSessions->has($sCode))
                                        <a href="{{ route('products.show', [$product->slug, 'session' => $sCode]) }}"
                                           class="px-3 py-1 rounded-full font-bold border transition {{ $selectedSessionCode === $sCode ? 'bg-signature-pink text-white border-signature-pink' : 'bg-white text-deep-plum border-soft-border' }}">
                                            {{ $sLbl }}
                                        </a>
                                    @endif
                                @endforeach
                            </div>
                        </div>

                        <p class="text-xs text-berry-text leading-relaxed">
                            {{ $productRankRow->explanation_summary }}
                        </p>

                        @if ($productSawDetails->isNotEmpty())
                            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 text-xs">
                                @foreach ($productSawDetails as $det)
                                    <div class="p-2.5 rounded-xl bg-white border border-soft-border text-center">
                                        <span class="font-bold text-[#255075] block">{{ $det->criterion?->code }}</span>
                                        <span class="text-[10px] text-berry-text block">Kontribusi</span>
                                        <strong class="font-mono text-xs text-signature-pink">{{ number_format((float) $det->contribution_value, 4, ',', '.') }}</strong>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Data Sources --}}
                @if ($product->dataSources->isNotEmpty())
                    <div class="pt-2 border-t border-soft-border space-y-2">
                        <h2 class="font-sans text-xs font-bold uppercase tracking-wider text-berry-text">Sumber Data Produk</h2>
                        @foreach ($product->dataSources as $src)
                            <div class="text-xs text-berry-text bg-[#FCFAFE] p-3 rounded-xl border border-soft-border break-all">
                                <p class="font-semibold text-deep-plum">{{ $src->title }}</p>
                                @if ($src->url)
                                    <a href="{{ $src->url }}" target="_blank" rel="noopener noreferrer" class="text-[#255075] hover:text-signature-pink underline">
                                        {{ $src->url }}
                                    </a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection
