@extends('layouts.app')

@section('title', 'Daftar Brand Skincare — Cloudie Glow')

@section('content')
    <section class="bg-cloudie-hero border-b border-soft-border py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <span class="text-xs font-bold uppercase tracking-wider text-signature-pink">Verified Brand Directory</span>
            <h1 class="font-editorial text-3xl sm:text-4xl font-bold text-deep-plum mt-1">
                {{ $brands->count() }} Brand pada Database Cloudie Glow
            </h1>
            <p class="text-sm text-berry-text mt-2 max-w-2xl">
                Seluruh brand di bawah ini berasal langsung dari daftar 30 alternatif produk pada workbook penelitian Kelompok 9.
            </p>
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10">
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
            @foreach ($brands as $brand)
                <a href="{{ route('discover', ['brand' => $brand->slug]) }}"
                   class="cloudie-card-interactive rounded-[20px] p-5 flex flex-col justify-between gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-[#FCE8F2] to-[#E3F2FD] border border-[#C5E3FA] text-signature-pink font-editorial font-bold text-lg flex items-center justify-center">
                        {{ mb_substr($brand->name, 0, 1) }}
                    </div>
                    <div>
                        <h2 class="font-sans text-sm font-bold text-deep-plum">{{ $brand->name }}</h2>
                        <p class="text-xs text-berry-text mt-0.5">{{ $brand->products_count }} produk alternatif</p>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
@endsection
