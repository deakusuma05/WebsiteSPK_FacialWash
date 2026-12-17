@extends('layouts.admin')

@section('title', 'Master Produk — Admin Cloudie Glow')
@section('heading', '2. Master Produk Facial Wash')

@section('content')
    <div x-data="{ showCreate: false, editId: null }" class="space-y-6">
        {{-- Search, Filter & Add Bar --}}
        <div class="bg-white rounded-[22px] border border-[#E4D3E2] p-5 shadow-xs space-y-4">
            <form action="{{ route('admin.products.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div class="lg:col-span-2">
                    <label for="prod-q" class="block text-xs font-bold text-berry-text mb-1">Cari Kode / Nama / Brand</label>
                    <input id="prod-q" type="search" name="q" value="{{ $search }}" placeholder="Contoh: A27, Garnier, Wardah..."
                           class="w-full px-3.5 py-2 rounded-xl bg-[#FFF7FB] border border-[#DECBE2] text-sm">
                </div>
                <div>
                    <label for="prod-brand" class="block text-xs font-bold text-berry-text mb-1">Filter Brand</label>
                    <select id="prod-brand" name="brand_id" class="w-full px-3.5 py-2 rounded-xl bg-[#FFF7FB] border border-[#DECBE2] text-sm">
                        <option value="">Semua Brand</option>
                        @foreach ($brands as $b)
                            <option value="{{ $b->id }}" @selected((string) $brandId === (string) $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="prod-ver" class="block text-xs font-bold text-berry-text mb-1">Status Verifikasi</label>
                    <select id="prod-ver" name="verification_status" class="w-full px-3.5 py-2 rounded-xl bg-[#FFF7FB] border border-[#DECBE2] text-sm">
                        <option value="">Semua Status</option>
                        <option value="verified" @selected($verification === 'verified')>Verified</option>
                        <option value="partial_needs_verification" @selected($verification === 'partial_needs_verification')>Partial / Perlu Verifikasi</option>
                        <option value="unverified" @selected($verification === 'unverified')>Unverified</option>
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#255075] text-white text-xs font-bold hover:opacity-90 transition">
                        Filter
                    </button>
                    <a href="{{ route('admin.products.index') }}" class="px-3 py-2 rounded-xl bg-gray-100 text-xs font-semibold text-deep-plum hover:bg-gray-200">
                        Reset
                    </a>
                    <button type="button" @click="showCreate = !showCreate"
                            class="ml-auto px-4 py-2 rounded-xl bg-signature-pink text-white text-xs font-bold hover:bg-[#d9629b] transition">
                        + Produk Baru
                    </button>
                </div>
            </form>

            {{-- Expandable Create Product Form --}}
            <div x-show="showCreate" x-transition style="display: none;" class="pt-4 border-t border-soft-border">
                <form action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4 bg-[#FFF9FC] p-5 rounded-2xl border border-[#F3C6DE]">
                    @csrf
                    <h2 class="font-editorial text-lg font-bold text-deep-plum">Tambah Alternatif Produk Baru</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 text-xs">
                        <div>
                            <label class="block font-bold mb-1">Kode Alternatif *</label>
                            <input type="text" name="code" value="{{ old('code') }}" placeholder="A31" required class="w-full px-3 py-2 rounded-xl bg-white border border-[#DECBE2]">
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Brand *</label>
                            <select name="brand_id" required class="w-full px-3 py-2 rounded-xl bg-white border border-[#DECBE2]">
                                @foreach ($brands as $b)
                                    <option value="{{ $b->id }}">{{ $b->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-bold mb-1">Nama Lengkap Produk *</label>
                            <input type="text" name="name" value="{{ old('name') }}" required class="w-full px-3 py-2 rounded-xl bg-white border border-[#DECBE2]">
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Harga Aktual (Rp, Opsional)</label>
                            <input type="number" name="actual_price_idr" min="1" placeholder="Contoh: 32000" class="w-full px-3 py-2 rounded-xl bg-white border border-[#DECBE2]">
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Isi Kemasan (Opsional)</label>
                            <div class="flex gap-1.5">
                                <input type="number" step="0.01" name="package_volume_value" placeholder="100" class="w-2/3 px-3 py-2 rounded-xl bg-white border border-[#DECBE2]">
                                <select name="package_volume_unit" class="w-1/3 px-2 py-2 rounded-xl bg-white border border-[#DECBE2]">
                                    <option value="ml">ml</option>
                                    <option value="gr">gr</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Klaim Sasaran Kulit</label>
                            <input type="text" name="skin_type_claim" placeholder="Khusus kulit berminyak" class="w-full px-3 py-2 rounded-xl bg-white border border-[#DECBE2]">
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Status Verifikasi *</label>
                            <select name="verification_status" class="w-full px-3 py-2 rounded-xl bg-white border border-[#DECBE2]">
                                <option value="partial_needs_verification">Partial / Perlu Verifikasi</option>
                                <option value="verified">Verified</option>
                                <option value="unverified">Unverified</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Upload Foto Produk (Opsional)</label>
                            <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" class="w-full px-3 py-1.5 rounded-xl bg-white border border-[#DECBE2]">
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Path / URL Foto (Opsional)</label>
                            <input type="text" name="image_url" placeholder="images/products/A31.jpg atau https://..." class="w-full px-3 py-2 rounded-xl bg-white border border-[#DECBE2]">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-bold mb-1">Kandungan Aktif Terverifikasi (Opsional)</label>
                            <input type="text" name="active_ingredients_verified" placeholder="Salicylic Acid, Niacinamide..." class="w-full px-3 py-2 rounded-xl bg-white border border-[#DECBE2]">
                        </div>
                    </div>

                    {{-- Initial C1-C5 Matrix Scores --}}
                    <div class="pt-2 border-t border-[#F3C6DE]">
                        <p class="text-xs font-bold text-deep-plum mb-2">Nilai Awal Matriks Keputusan ({{ $datasetVersion?->version_code }})</p>
                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 text-xs">
                            @foreach ($criteria as $c)
                                <div>
                                    <label class="block font-semibold text-berry-text mb-1">{{ $c->code }} ({{ $c->scale_min }}–{{ $c->scale_max }})</label>
                                    <input type="number" name="scores[{{ $c->code }}]" min="{{ $c->scale_min }}" max="{{ $c->scale_max }}" value="{{ $c->scale_min }}"
                                           class="w-full px-3 py-1.5 rounded-xl bg-white border border-[#DECBE2] font-mono">
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2">
                        <input type="hidden" name="is_active" value="1">
                        <button type="button" @click="showCreate = false" class="px-4 py-2 rounded-full bg-white border border-soft-border text-xs font-bold">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-full bg-signature-pink text-white text-xs font-bold">
                            <span data-submit-label>Simpan Produk</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Products Table --}}
        <div class="bg-white rounded-[22px] border border-[#E4D3E2] shadow-xs overflow-hidden">
            @if ($products->isEmpty())
                <div class="p-12 text-center space-y-2">
                    <p class="font-editorial text-xl font-bold text-deep-plum">Tidak Ada Produk Ditemukan</p>
                    <p class="text-xs text-berry-text">Sesuaikan kata kunci pencarian atau tambahkan produk baru.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm text-left">
                        <thead class="bg-[#EEF7FE] text-[#255075] font-bold border-b border-[#DCE8F6]">
                            <tr>
                                <th class="px-4 py-3">Kode</th>
                                <th class="px-4 py-3">Nama Produk &amp; Brand</th>
                                <th class="px-4 py-3">Harga / 100 ml</th>
                                <th class="px-4 py-3">Verifikasi</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-soft-border">
                            @foreach ($products as $product)
                                @php $thumbUrl = $product->resolvedImageUrl(); @endphp
                                <tr class="hover:bg-[#FFF9FC]">
                                    <td class="px-4 py-3 font-mono font-bold text-[#255075]">{{ $product->code }}</td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-xl bg-white border border-[#DCE8F6] p-1 flex items-center justify-center shrink-0 overflow-hidden">
                                                @if ($thumbUrl)
                                                    <img src="{{ $thumbUrl }}" alt="{{ $product->name }}" class="w-full h-full object-contain" loading="lazy">
                                                @else
                                                    <span class="text-[10px] font-bold text-berry-text/60">N/A</span>
                                                @endif
                                            </div>
                                            <div>
                                                <p class="font-bold text-deep-plum">{{ $product->name }}</p>
                                                <p class="text-xs text-signature-pink font-semibold">{{ $product->brand?->name }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs">
                                        @if ($product->hasVerifiedPricePer100Ml())
                                            <span class="font-bold text-deep-plum">Rp{{ number_format((float) $product->price_per_100ml_idr, 0, ',', '.') }}</span>
                                        @else
                                            <span class="text-berry-text italic">Belum tersedia</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $product->verification_status === 'verified' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $product->verification_status }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $product->is_active ? 'bg-[#E3F2FD] text-[#255075]' : 'bg-gray-100 text-gray-600' }}">
                                            {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap space-x-1.5">
                                        <button type="button"
                                                @click="editId = (editId === {{ $product->id }} ? null : {{ $product->id }})"
                                                class="px-3 py-1 rounded-full bg-[#FCE8F2] text-deep-plum text-xs font-bold hover:bg-signature-pink hover:text-white transition">
                                            Edit
                                        </button>
                                        <form action="{{ route('admin.products.destroy', $product) }}" method="POST" class="inline" data-confirm="1">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button"
                                                    @click="askConfirm($event, 'Hapus produk {{ $product->code }} ({{ addslashes($product->name) }}) dari master aktif? Snapshot ranking lama akan tetap utuh.')"
                                                    class="px-3 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold hover:bg-rose-600 hover:text-white transition">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>

                                {{-- Inline Edit Form Row --}}
                                <tr x-show="editId === {{ $product->id }}" style="display: none;" class="bg-[#FFF5FA]">
                                    <td colspan="6" class="p-5">
                                        <form action="{{ route('admin.products.update', $product) }}" method="POST" enctype="multipart/form-data" class="space-y-3 text-xs">
                                            @csrf
                                            @method('PUT')
                                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                                                <div>
                                                    <label class="block font-bold mb-1">Kode</label>
                                                    <input type="text" name="code" value="{{ $product->code }}" required class="w-full px-3 py-2 rounded-xl bg-white border border-[#DECBE2]">
                                                </div>
                                                <div>
                                                    <label class="block font-bold mb-1">Brand</label>
                                                    <select name="brand_id" class="w-full px-3 py-2 rounded-xl bg-white border border-[#DECBE2]">
                                                        @foreach ($brands as $b)
                                                            <option value="{{ $b->id }}" @selected($product->brand_id === $b->id)>{{ $b->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="sm:col-span-2">
                                                    <label class="block font-bold mb-1">Nama Produk</label>
                                                    <input type="text" name="name" value="{{ $product->name }}" required class="w-full px-3 py-2 rounded-xl bg-white border border-[#DECBE2]">
                                                </div>
                                                <div>
                                                    <label class="block font-bold mb-1">Harga Aktual (Rp)</label>
                                                    <input type="number" name="actual_price_idr" value="{{ $product->actual_price_idr }}" class="w-full px-3 py-2 rounded-xl bg-white border border-[#DECBE2]">
                                                </div>
                                                <div>
                                                    <label class="block font-bold mb-1">Volume &amp; Satuan</label>
                                                    <div class="flex gap-1.5">
                                                        <input type="number" step="0.01" name="package_volume_value" value="{{ $product->package_volume_value }}" class="w-2/3 px-3 py-2 rounded-xl bg-white border border-[#DECBE2]">
                                                        <select name="package_volume_unit" class="w-1/3 px-2 py-2 rounded-xl bg-white border border-[#DECBE2]">
                                                            <option value="ml" @selected($product->package_volume_unit === 'ml')>ml</option>
                                                            <option value="gr" @selected($product->package_volume_unit === 'gr')>gr</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="block font-bold mb-1">Klaim Kulit</label>
                                                    <input type="text" name="skin_type_claim" value="{{ $product->skin_type_claim }}" class="w-full px-3 py-2 rounded-xl bg-white border border-[#DECBE2]">
                                                </div>
                                                <div>
                                                    <label class="block font-bold mb-1">Status Verifikasi</label>
                                                    <select name="verification_status" class="w-full px-3 py-2 rounded-xl bg-white border border-[#DECBE2]">
                                                        <option value="verified" @selected($product->verification_status === 'verified')>verified</option>
                                                        <option value="partial_needs_verification" @selected($product->verification_status === 'partial_needs_verification')>partial_needs_verification</option>
                                                        <option value="unverified" @selected($product->verification_status === 'unverified')>unverified</option>
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block font-bold mb-1">Upload Foto Baru (Opsional)</label>
                                                    <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" class="w-full px-3 py-1.5 rounded-xl bg-white border border-[#DECBE2]">
                                                </div>
                                                <div>
                                                    <label class="block font-bold mb-1">Path / URL Foto</label>
                                                    <input type="text" name="image_url" value="{{ $product->image_url }}" placeholder="images/products/{{ $product->code }}.jpg" class="w-full px-3 py-2 rounded-xl bg-white border border-[#DECBE2]">
                                                </div>
                                                <div>
                                                    <label class="block font-bold mb-1">Tekstur</label>
                                                    <input type="text" name="texture_label" value="{{ $product->texture_label }}" class="w-full px-3 py-2 rounded-xl bg-white border border-[#DECBE2]">
                                                </div>
                                                <div class="flex items-end">
                                                    <label class="inline-flex items-center gap-2 font-bold">
                                                        <input type="checkbox" name="is_active" value="1" @checked($product->is_active)>
                                                        <span>Produk Aktif</span>
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="flex justify-end gap-2 pt-2">
                                                <button type="button" @click="editId = null" class="px-4 py-1.5 rounded-full bg-white border border-soft-border font-bold">Tutup</button>
                                                <button type="submit" class="px-5 py-1.5 rounded-full bg-signature-pink text-white font-bold">
                                                    <span data-submit-label>Simpan Perubahan</span>
                                                </button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-soft-border">
                    {{ $products->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
