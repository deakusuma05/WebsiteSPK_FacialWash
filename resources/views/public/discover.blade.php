@extends('layouts.app')

@section('title', 'Katalog Facial Wash Kulit Berminyak — Cloudie Glow')

@section('content')
    <section class="bg-cloudie-hero border-b-2 border-[#DECBE2] py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <span class="inline-block px-3 py-1 rounded-full bg-white border border-[#C5E3FA] text-xs font-bold uppercase tracking-wider text-[#255075]">
                    Product Catalog
                </span>
                <h1 class="font-editorial text-3xl sm:text-4xl font-bold text-deep-plum mt-2">
                    Katalog Facial Wash Kulit Berminyak
                </h1>
                <p class="text-sm text-berry-text mt-2 max-w-2xl">
                    Jelajahi daftar produk facial wash berdasarkan brand, sasaran jenis kulit, dan tekstur pembersih.
                </p>
            </div>
            <a href="{{ route('products.compare') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-white border border-[#C5E3FA] text-xs font-bold text-[#255075] hover:border-signature-pink hover:text-signature-pink transition shrink-0">
                <i data-lucide="columns-3" class="w-4 h-4"></i>
                <span>Bandingkan Produk</span>
            </a>
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8">
        <form action="{{ route('discover') }}" method="GET" class="cloudie-frame rounded-[24px] p-6 mb-8 space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                <div>
                    <label for="filter-q" class="block text-xs font-semibold text-berry-text mb-1.5">Cari Nama / Kode</label>
                    <input id="filter-q" type="search" name="q" value="{{ $search }}" placeholder="Garnier, Wardah, A27..."
                           class="w-full px-3.5 py-2.5 rounded-xl bg-pink-mist/50 border border-soft-border text-sm">
                </div>

                <div>
                    <label for="filter-brand" class="block text-xs font-semibold text-berry-text mb-1.5">Brand</label>
                    <select id="filter-brand" name="brand" class="w-full px-3.5 py-2.5 rounded-xl bg-pink-mist/50 border border-soft-border text-sm">
                        <option value="">Semua Brand ({{ $brands->count() }})</option>
                        @foreach ($brands as $brand)
                            <option value="{{ $brand->slug }}" @selected($brandSlug === $brand->slug)>{{ $brand->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-skin" class="block text-xs font-semibold text-berry-text mb-1.5">Sasaran Kulit (C1)</label>
                    <select id="filter-skin" name="skin_type" class="w-full px-3.5 py-2.5 rounded-xl bg-pink-mist/50 border border-soft-border text-sm">
                        <option value="">Semua Kategori</option>
                        @foreach ($skinTypeOptions as $opt)
                            <option value="{{ $opt }}" @selected($skinType === $opt)>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-texture" class="block text-xs font-semibold text-berry-text mb-1.5">Tekstur (C5)</label>
                    <select id="filter-texture" name="texture" class="w-full px-3.5 py-2.5 rounded-xl bg-pink-mist/50 border border-soft-border text-sm">
                        <option value="">Semua Tekstur</option>
                        @foreach ($textureOptions as $opt)
                            <option value="{{ $opt }}" @selected($texture === $opt)>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-sort" class="block text-xs font-semibold text-berry-text mb-1.5">Urutkan</label>
                    <select id="filter-sort" name="sort" class="w-full px-3.5 py-2.5 rounded-xl bg-pink-mist/50 border border-soft-border text-sm">
                        <option value="code" @selected(($sort ?? 'code') === 'code')>Kode (A1 – A30)</option>
                        <option value="name" @selected(($sort ?? 'code') === 'name')>Nama (A – Z)</option>
                    </select>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2 border-t border-soft-border">
                <p class="text-xs text-berry-text">
                    Menampilkan produk pada versi data <strong>{{ $datasetVersion?->version_code }}</strong>.
                </p>
                <div class="flex items-center gap-2.5">
                    <a href="{{ route('discover') }}" class="px-4 py-2 rounded-full text-xs font-semibold text-berry-text bg-pink-mist hover:text-deep-plum transition">
                        Reset Filter
                    </a>
                    <button type="submit" class="px-5 py-2 rounded-full text-xs font-semibold text-white bg-signature-pink hover:bg-[#d9629b] transition">
                        Terapkan Filter
                    </button>
                </div>
            </div>
        </form>

        @if ($products->isEmpty())
            <div class="cloudie-frame rounded-[24px] p-12 text-center space-y-3">
                <div class="w-12 h-12 rounded-2xl bg-pink-mist text-signature-pink flex items-center justify-center mx-auto">
                    <i data-lucide="search-x" class="w-6 h-6"></i>
                </div>
                <h2 class="font-editorial text-2xl font-bold text-deep-plum">Tidak Ada Produk yang Memenuhi Filter</h2>
                <p class="text-sm text-berry-text max-w-md mx-auto">
                    Coba ganti kata kunci pencarian atau atur ulang pilihan filter di atas.
                </p>
                <div class="pt-2">
                    <a href="{{ route('discover') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-signature-pink text-white text-xs font-semibold">
                        Reset Filter
                    </a>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-7">
                @foreach ($products as $product)
                    <x-product-card
                        :product="$product"
                        :rankResult="$rankingByProductId[$product->id] ?? null"
                    />
                @endforeach
            </div>

            <div class="mt-10">
                {{ $products->links() }}
            </div>
        @endif
    </section>
@endsection
