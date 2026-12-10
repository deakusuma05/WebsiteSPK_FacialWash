@extends('layouts.admin')

@section('title', 'Master Brand — Admin Cloudie Glow')
@section('heading', '3. Master Brand Skincare')

@section('content')
    <div x-data="{ editId: null }" class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Add Brand Form --}}
            <div class="lg:col-span-4 bg-white rounded-[22px] border border-[#E4D3E2] p-6 shadow-xs h-fit">
                <h2 class="font-editorial text-lg font-bold text-deep-plum mb-3">Tambah Brand Baru</h2>
                <form action="{{ route('admin.brands.store') }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold mb-1">Nama Brand *</label>
                        <input type="text" name="name" required placeholder="Contoh: Somethinc" class="w-full px-3.5 py-2 rounded-xl bg-[#FFF7FB] border border-[#DECBE2]">
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Negara Asal</label>
                        <input type="text" name="country" placeholder="Indonesia / Korea Selatan / Prancis" class="w-full px-3.5 py-2 rounded-xl bg-[#FFF7FB] border border-[#DECBE2]">
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Website Resmi</label>
                        <input type="url" name="website_url" placeholder="https://..." class="w-full px-3.5 py-2 rounded-xl bg-[#FFF7FB] border border-[#DECBE2]">
                    </div>
                    <input type="hidden" name="is_active" value="1">
                    <button type="submit" class="w-full py-2.5 rounded-full bg-signature-pink text-white font-bold hover:bg-[#d9629b] transition">
                        <span data-submit-label>+ Simpan Brand</span>
                    </button>
                </form>
            </div>

            {{-- Brand List --}}
            <div class="lg:col-span-8 bg-white rounded-[22px] border border-[#E4D3E2] shadow-xs overflow-hidden">
                <div class="p-4 border-b border-soft-border flex flex-wrap items-center justify-between gap-3">
                    <form action="{{ route('admin.brands.index') }}" method="GET" class="flex items-center gap-2 flex-1">
                        <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama brand..."
                               class="w-full max-w-xs px-3.5 py-2 rounded-xl bg-[#FFF7FB] border border-[#DECBE2] text-xs">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#255075] text-white text-xs font-bold">Cari</button>
                        @if ($search !== '')
                            <a href="{{ route('admin.brands.index') }}" class="text-xs text-berry-text underline">Reset</a>
                        @endif
                    </form>
                </div>

                @if ($brands->isEmpty())
                    <div class="p-10 text-center text-xs text-berry-text">Tidak ada brand yang cocok dengan pencarian.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-xs sm:text-sm text-left">
                            <thead class="bg-[#EEF7FE] text-[#255075] font-bold">
                                <tr>
                                    <th class="px-4 py-3">Nama Brand</th>
                                    <th class="px-4 py-3">Produk</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-soft-border">
                                @foreach ($brands as $brand)
                                    <tr>
                                        <td class="px-4 py-3 font-bold text-deep-plum">
                                            {{ $brand->name }}
                                            @if ($brand->country)
                                                <span class="block text-[11px] font-normal text-berry-text">{{ $brand->country }}</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 font-mono font-semibold text-[#255075]">{{ $brand->products_count }}</td>
                                        <td class="px-4 py-3">
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $brand->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">
                                                {{ $brand->is_active ? 'Aktif' : 'Nonaktif' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right space-x-1.5">
                                            <button type="button" @click="editId = (editId === {{ $brand->id }} ? null : {{ $brand->id }})"
                                                    class="px-3 py-1 rounded-full bg-[#FCE8F2] text-deep-plum text-xs font-bold">
                                                Edit
                                            </button>
                                            <form action="{{ route('admin.brands.destroy', $brand) }}" method="POST" class="inline" data-confirm="1">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button"
                                                        @click="askConfirm($event, 'Hapus brand {{ addslashes($brand->name) }}?')"
                                                        class="px-3 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold">
                                                    Hapus
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    <tr x-show="editId === {{ $brand->id }}" style="display: none;" class="bg-[#FFF7FB]">
                                        <td colspan="4" class="p-4">
                                            <form action="{{ route('admin.brands.update', $brand) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-2.5 items-end text-xs">
                                                @csrf
                                                @method('PUT')
                                                <div>
                                                    <label class="block font-bold mb-1">Nama</label>
                                                    <input type="text" name="name" value="{{ $brand->name }}" required class="w-full px-3 py-1.5 rounded-xl bg-white border border-[#DECBE2]">
                                                </div>
                                                <div>
                                                    <label class="block font-bold mb-1">Negara</label>
                                                    <input type="text" name="country" value="{{ $brand->country }}" class="w-full px-3 py-1.5 rounded-xl bg-white border border-[#DECBE2]">
                                                </div>
                                                <div>
                                                    <label class="inline-flex items-center gap-1.5 font-bold">
                                                        <input type="checkbox" name="is_active" value="1" @checked($brand->is_active)>
                                                        <span>Aktif</span>
                                                    </label>
                                                </div>
                                                <button type="submit" class="px-4 py-1.5 rounded-full bg-signature-pink text-white font-bold">
                                                    <span data-submit-label>Simpan</span>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="p-4 border-t border-soft-border">{{ $brands->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection
