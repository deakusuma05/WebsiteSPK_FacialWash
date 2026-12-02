@extends('layouts.app')

@section('title', $product->name . ' — Cloudie Glow')

@section('content')
    <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-10">
        <nav class="text-xs text-berry-text mb-6 flex items-center gap-2" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-signature-pink">Home</a>
            <span>/</span>
            <a href="{{ route('discover') }}" class="hover:text-signature-pink">Discover</a>
            <span>/</span>
            <span class="text-deep-plum font-semibold truncate">{{ $product->name }}</span>
        </nav>

        <div class="cloudie-frame rounded-[28px] p-6 sm:p-10 grid grid-cols-1 lg:grid-cols-12 gap-8">
            {{-- Product Photo Box --}}
            @php
                $c5Eval = $product->evaluations->first(fn ($ev) => $ev->criterion?->code === 'C5');
                $c5Score = $c5Eval?->score ?? 4;
                $detailFallbackImg = match (true) {
                    $c5Score >= 4 => asset('images/textures/gel-cleanser.jpg'),
                    $c5Score === 3 => asset('images/textures/foam-cleanser.jpg'),
                    default => asset('images/textures/cream-cleanser.jpg'),
                };
            @endphp
            <div class="lg:col-span-5 bg-white rounded-[22px] border-2 border-[#C5E3FA] aspect-square flex flex-col items-center justify-center p-6 relative overflow-hidden shadow-inner">
                <span class="absolute top-4 left-4 z-10 px-3 py-1 rounded-full text-xs font-bold bg-[#E3F2FD] text-[#255075] border border-[#BBDDF8]">
                    Alternatif {{ $product->code }}
                </span>

                @if ($product->image_url)
                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-full h-full object-contain">
                @else
                    <img src="{{ $detailFallbackImg }}" alt="Ilustrasi tekstur {{ $product->name }}" class="w-full h-full object-contain">
                    <span class="absolute bottom-3 inset-x-4 text-center py-1.5 px-3 rounded-full bg-white/95 border border-[#DECBE2] text-[11px] text-berry-text font-medium shadow-xs">
                        Ilustrasi tekstur • Foto kemasan resmi belum diunggah
                    </span>
                @endif
            </div>

            {{-- Product Information & Matrix Scores --}}
            <div class="lg:col-span-7 space-y-6">
                <div>
                    <a href="{{ route('discover', ['brand' => $product->brand?->slug]) }}"
                       class="text-xs font-bold uppercase tracking-wider text-signature-pink hover:underline">
                        {{ $product->brand?->name }}
                    </a>
                    <h1 class="font-editorial text-2xl sm:text-3xl font-bold text-deep-plum mt-1">
                        {{ $product->name }}
                    </h1>
                    <div class="mt-3 inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs bg-pink-mist text-berry-text border border-soft-border">
                        <i data-lucide="info" class="w-3.5 h-3.5 text-signature-pink"></i>
                        <span>Status bukti data: <strong>Perlu verifikasi pelengkap ({{ $product->verification_status }})</strong></span>
                    </div>
                </div>

                {{-- Verified / Unverified Attributes --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-xs">
                    <div class="p-3.5 rounded-2xl bg-pink-mist/50 border border-soft-border">
                        <span class="text-berry-text block mb-0.5">Harga &amp; Ukuran Kemasan Aktual</span>
                        <strong class="text-deep-plum text-sm">
                            @if ($product->hasVerifiedPricePer100Ml())
                                Rp{{ number_format((float) $product->price_per_100ml_idr, 0, ',', '.') }} / 100 ml
                            @else
                                Belum tersedia di workbook sumber
                            @endif
                        </strong>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-pink-mist/50 border border-soft-border">
                        <span class="text-berry-text block mb-0.5">Sasaran Jenis Kulit (C1)</span>
                        <strong class="text-deep-plum text-sm">{{ $product->skin_type_claim ?? 'Belum tersedia' }}</strong>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-pink-mist/50 border border-soft-border">
                        <span class="text-berry-text block mb-0.5">Kandungan Aktif Terverifikasi</span>
                        <strong class="text-deep-plum text-sm">{{ $product->active_ingredients_verified ?? 'Daftar INCI lengkap belum terverifikasi' }}</strong>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-pink-mist/50 border border-soft-border">
                        <span class="text-berry-text block mb-0.5">Kategori Tekstur (C5)</span>
                        <strong class="text-deep-plum text-sm">{{ $product->texture_label ?? 'Belum tersedia' }}</strong>
                    </div>
                </div>

                {{-- C1-C5 Decision Matrix Scores --}}
                <div>
                    <h2 class="font-sans text-sm font-bold text-deep-plum mb-3">
                        Skor Matriks Keputusan Bersama ({{ $datasetVersion?->version_code }})
                    </h2>
                    <div class="grid grid-cols-1 sm:grid-cols-5 gap-2.5">
                        @foreach ($product->evaluations->sortBy(fn ($e) => $e->criterion?->display_order) as $eval)
                            <div class="p-3 rounded-2xl bg-white border border-soft-border text-center">
                                <span class="text-[11px] font-bold text-signature-pink block">{{ $eval->criterion?->code }}</span>
                                <span class="font-editorial text-2xl font-bold text-deep-plum block my-0.5">{{ $eval->score }}</span>
                                <span class="text-[10px] text-berry-text block truncate" title="{{ $eval->criterion?->name }}">
                                    {{ $eval->criterion?->name }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Data Sources --}}
                @if ($product->dataSources->isNotEmpty())
                    <div class="pt-2 border-t border-soft-border space-y-2">
                        <h2 class="font-sans text-xs font-bold uppercase tracking-wider text-berry-text">Sumber Referensi Tercatat</h2>
                        @foreach ($product->dataSources as $src)
                            <div class="text-xs text-berry-text bg-pink-mist/40 p-3 rounded-xl border border-soft-border break-all">
                                <p class="font-semibold text-deep-plum">{{ $src->title }}</p>
                                @if ($src->url)
                                    <a href="{{ $src->url }}" target="_blank" rel="noopener noreferrer" class="text-signature-pink hover:underline">
                                        {{ $src->url }}
                                    </a>
                                @endif
                                @if ($src->notes)
                                    <p class="mt-0.5 text-[11px]">{{ $src->notes }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection
