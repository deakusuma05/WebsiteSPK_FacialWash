@extends('layouts.admin')

@section('title', 'Matriks Keputusan Bersama — Admin Cloudie Glow')
@section('heading', '8. Matriks Keputusan Bersama & Data Versioning')

@section('content')
    <div x-data="{ showNewVersion: false }" class="space-y-6">
        {{-- Top Version & Completeness Bar --}}
        <div class="bg-white rounded-[22px] border border-[#E4D3E2] p-5 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <form action="{{ route('admin.decision-matrix.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                    <select name="version_id" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl bg-[#EEF7FE] border border-[#C5E3FA] text-xs font-bold text-[#255075]">
                        @foreach ($versions as $ver)
                            <option value="{{ $ver->id }}" @selected($activeVersion?->id === $ver->id)>
                                {{ $ver->version_code }} {{ $ver->is_current ? '(Aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <input type="search" name="q" value="{{ $search }}" placeholder="Cari kode / produk..."
                           class="px-3.5 py-2 rounded-xl bg-[#FFF7FB] border border-[#DECBE2] text-xs">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#255075] text-white text-xs font-bold">Cari</button>
                </form>

                <div class="flex items-center gap-3">
                    <span class="px-3 py-1.5 rounded-full text-xs font-bold {{ $filledCells === $expectedCells ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                        Kelengkapan: {{ $filledCells }} / {{ $expectedCells }} sel
                    </span>
                    <button type="button" @click="showNewVersion = !showNewVersion"
                            class="px-4 py-2 rounded-full bg-[#FCE8F2] text-deep-plum border border-[#F3C6DE] text-xs font-bold hover:bg-signature-pink hover:text-white transition">
                        + Buat Versi Dataset Baru
                    </button>
                </div>
            </div>

            <div x-show="showNewVersion" x-transition style="display: none;" class="pt-4 border-t border-soft-border">
                <form action="{{ route('admin.decision-matrix.versions.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end text-xs bg-[#F4F9FE] p-4 rounded-2xl border border-[#C5E3FA]">
                    @csrf
                    <div>
                        <label class="block font-bold mb-1">Kode Versi Baru *</label>
                        <input type="text" name="version_code" placeholder="DS-2026-V2" required class="w-full px-3 py-2 rounded-xl bg-white border border-[#C5E3FA]">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-bold mb-1">Nama Versi *</label>
                        <input type="text" name="name" placeholder="Revisi Matriks Keputusan v2" required class="w-full px-3 py-2 rounded-xl bg-white border border-[#C5E3FA]">
                    </div>
                    <button type="submit" class="py-2 px-4 rounded-full bg-[#255075] text-white font-bold">
                        <span data-submit-label>Kloning &amp; Aktifkan Versi</span>
                    </button>
                </form>
            </div>
        </div>

        {{-- Editable Matrix Form --}}
        @if ($activeVersion)
            <form action="{{ route('admin.decision-matrix.update') }}" method="POST" class="bg-white rounded-[22px] border border-[#E4D3E2] shadow-xs overflow-hidden">
                @csrf
                @method('PUT')
                <input type="hidden" name="dataset_version_id" value="{{ $activeVersion->id }}">

                <div class="p-4 border-b border-soft-border flex items-center justify-between bg-[#FCFAFE]">
                    <p class="text-xs text-berry-text">
                        Edit nilai skor alternatif sesuai rentang skala masing-masing kriteria, lalu klik <strong>Simpan Matriks</strong>.
                    </p>
                    <button type="submit" class="px-5 py-2 rounded-full bg-signature-pink text-white text-xs font-bold hover:bg-[#d9629b] transition">
                        <span data-submit-label>Simpan Matriks Halaman Ini</span>
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm text-left">
                        <thead class="bg-[#EEF7FE] text-[#255075] font-bold">
                            <tr>
                                <th class="px-4 py-3">Kode</th>
                                <th class="px-4 py-3">Nama Produk</th>
                                @foreach ($criteria as $c)
                                    <th class="px-3 py-3 text-center">
                                        {{ $c->code }}
                                        <span class="block text-[10px] font-normal">{{ ucfirst($c->attribute) }} ({{ $c->scale_min }}–{{ $c->scale_max }})</span>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-soft-border">
                            @foreach ($products as $product)
                                @php $evalByCrit = $product->evaluations->pluck('score', 'criterion_id'); @endphp
                                <tr>
                                    <td class="px-4 py-2.5 font-mono font-bold text-[#255075]">{{ $product->code }}</td>
                                    <td class="px-4 py-2.5 font-semibold text-deep-plum">{{ $product->name }}</td>
                                    @foreach ($criteria as $c)
                                        <td class="px-3 py-2 text-center">
                                            <input type="number"
                                                   name="matrix[{{ $product->id }}][{{ $c->id }}]"
                                                   min="{{ $c->scale_min }}"
                                                   max="{{ $c->scale_max }}"
                                                   value="{{ $evalByCrit[$c->id] ?? $c->scale_min }}"
                                                   required
                                                   class="w-16 text-center px-2 py-1.5 rounded-xl bg-[#FFF7FB] border border-[#DECBE2] font-mono font-bold focus:bg-white focus:border-signature-pink">
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t border-soft-border flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>{{ $products->links() }}</div>
                    <button type="submit" class="px-6 py-2.5 rounded-full bg-signature-pink text-white text-xs font-bold hover:bg-[#d9629b] transition">
                        <span data-submit-label>Simpan Matriks Halaman Ini</span>
                    </button>
                </div>
            </form>
        @endif
    </div>
@endsection
