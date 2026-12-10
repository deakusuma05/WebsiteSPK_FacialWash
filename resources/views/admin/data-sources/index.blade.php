@extends('layouts.admin')

@section('title', 'Bukti Sumber Data — Admin Cloudie Glow')
@section('heading', '7. Bukti Sumber Data Produk & Referensi Jurnal')

@section('content')
    <div x-data="{ showAdd: false }" class="space-y-6">
        <div class="bg-white rounded-[22px] border border-[#E4D3E2] p-5 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <form action="{{ route('admin.data-sources.index') }}" method="GET" class="flex flex-wrap items-center gap-2 flex-1">
                    <input type="search" name="q" value="{{ $search }}" placeholder="Cari judul / URL sumber..."
                           class="w-full max-w-xs px-3.5 py-2 rounded-xl bg-[#FFF7FB] border border-[#DECBE2] text-xs">
                    <select name="source_type" class="px-3 py-2 rounded-xl bg-[#FFF7FB] border border-[#DECBE2] text-xs">
                        <option value="">Semua Tipe</option>
                        <option value="product_reference" @selected($sourceType === 'product_reference')>Referensi Produk</option>
                        <option value="journal" @selected($sourceType === 'journal')>Jurnal Akademik</option>
                        <option value="official_brand" @selected($sourceType === 'official_brand')>Website Resmi Brand</option>
                        <option value="marketplace" @selected($sourceType === 'marketplace')>Marketplace Resmi</option>
                    </select>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#255075] text-white text-xs font-bold">Filter</button>
                    <a href="{{ route('admin.data-sources.index') }}" class="text-xs text-berry-text underline">Reset</a>
                </form>

                <button type="button" @click="showAdd = !showAdd" class="px-4 py-2 rounded-xl bg-signature-pink text-white text-xs font-bold">
                    + Tambah Bukti Sumber
                </button>
            </div>

            <div x-show="showAdd" x-transition style="display: none;" class="pt-4 border-t border-soft-border">
                <form action="{{ route('admin.data-sources.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs bg-[#FFF9FC] p-4 rounded-2xl border border-[#F3C6DE]">
                    @csrf
                    <div>
                        <label class="block font-bold mb-1">Produk Terkait (Opsional)</label>
                        <select name="product_id" class="w-full px-3 py-2 rounded-xl bg-white border border-[#DECBE2]">
                            <option value="">— Umum / Jurnal —</option>
                            @foreach ($products as $p)
                                <option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Tipe Sumber *</label>
                        <select name="source_type" required class="w-full px-3 py-2 rounded-xl bg-white border border-[#DECBE2]">
                            <option value="product_reference">product_reference</option>
                            <option value="official_brand">official_brand</option>
                            <option value="journal">journal</option>
                            <option value="marketplace">marketplace</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Status Verifikasi *</label>
                        <select name="verification_status" required class="w-full px-3 py-2 rounded-xl bg-white border border-[#DECBE2]">
                            <option value="verified">verified</option>
                            <option value="partial_needs_verification">partial_needs_verification</option>
                            <option value="unverified">unverified</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Judul Sumber *</label>
                        <input type="text" name="title" required class="w-full px-3 py-2 rounded-xl bg-white border border-[#DECBE2]">
                    </div>
                    <div>
                        <label class="block font-bold mb-1">URL Referensi</label>
                        <input type="url" name="url" placeholder="https://..." class="w-full px-3 py-2 rounded-xl bg-white border border-[#DECBE2]">
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Tanggal Pengambilan</label>
                        <input type="date" name="captured_at" class="w-full px-3 py-2 rounded-xl bg-white border border-[#DECBE2]">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-bold mb-1">Catatan</label>
                        <input type="text" name="notes" class="w-full px-3 py-2 rounded-xl bg-white border border-[#DECBE2]">
                    </div>
                    <div class="flex items-end justify-end">
                        <button type="submit" class="px-5 py-2 rounded-full bg-signature-pink text-white font-bold">
                            <span data-submit-label>Simpan Sumber</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="bg-white rounded-[22px] border border-[#E4D3E2] shadow-xs overflow-hidden">
            @if ($sources->isEmpty())
                <div class="p-10 text-center text-xs text-berry-text">Belum ada sumber data yang sesuai filter.</div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs text-left">
                        <thead class="bg-[#EEF7FE] text-[#255075] font-bold">
                            <tr>
                                <th class="px-4 py-3">Tipe &amp; Produk</th>
                                <th class="px-4 py-3">Judul &amp; Tautan</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-soft-border">
                            @foreach ($sources as $src)
                                <tr>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-0.5 rounded-full bg-[#FCE8F2] text-signature-pink font-bold text-[10px]">{{ $src->source_type }}</span>
                                        @if ($src->product)
                                            <p class="font-bold text-deep-plum mt-1">{{ $src->product->code }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 max-w-md">
                                        <p class="font-bold text-deep-plum">{{ $src->title }}</p>
                                        @if ($src->url)
                                            <a href="{{ $src->url }}" target="_blank" rel="noopener noreferrer" class="text-[#255075] underline break-all">{{ $src->url }}</a>
                                        @endif
                                        @if ($src->notes)
                                            <p class="text-berry-text mt-0.5">{{ $src->notes }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $src->verification_status === 'verified' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $src->verification_status }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <form action="{{ route('admin.data-sources.destroy', $src) }}" method="POST" data-confirm="1">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button"
                                                    @click="askConfirm($event, 'Hapus bukti sumber data ini?')"
                                                    class="px-3 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200 font-bold">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-soft-border">{{ $sources->links() }}</div>
            @endif
        </div>
    </div>
@endsection
