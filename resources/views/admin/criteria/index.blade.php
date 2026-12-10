@extends('layouts.admin')

@section('title', 'Master Kriteria & Rubrik Penilaian — Admin Cloudie Glow')
@section('heading', '4–5. Master Kriteria & Rubrik Penilaian SAW')

@section('content')
    <div class="space-y-6">
        <div class="bg-white rounded-[22px] border border-[#E4D3E2] p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xs">
            <div>
                <h2 class="font-editorial text-lg font-bold text-deep-plum">Tata Kelola Kriteria (C1–C5) &amp; Status Rubrik</h2>
                <p class="text-xs text-berry-text mt-0.5">Rubrik usulan awal dari workbook berstatus <code>draft</code> sampai disahkan oleh administrator.</p>
            </div>
            <form action="{{ route('admin.criteria.approve-all') }}" method="POST">
                @csrf
                <button type="submit" class="px-5 py-2.5 rounded-full bg-[#255075] text-white text-xs font-bold hover:opacity-90 transition">
                    <span data-submit-label>Sahkan Seluruh Rubrik (Approve All)</span>
                </button>
            </form>
        </div>

        @foreach ($criteria as $criterion)
            <div class="bg-white rounded-[22px] border border-[#E4D3E2] p-6 shadow-xs space-y-5">
                <form action="{{ route('admin.criteria.update', $criterion) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end text-xs">
                    @csrf
                    @method('PUT')
                    <div class="lg:col-span-2">
                        <label class="block font-bold text-deep-plum mb-1">{{ $criterion->code }} — Nama Kriteria</label>
                        <input type="text" name="name" value="{{ $criterion->name }}" required class="w-full px-3 py-2 rounded-xl bg-[#FFF7FB] border border-[#DECBE2]">
                    </div>
                    <div>
                        <label class="block font-bold text-deep-plum mb-1">Atribut SAW</label>
                        <select name="attribute" class="w-full px-3 py-2 rounded-xl bg-[#FFF7FB] border border-[#DECBE2]">
                            <option value="benefit" @selected($criterion->attribute === 'benefit')>Benefit</option>
                            <option value="cost" @selected($criterion->attribute === 'cost')>Cost</option>
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <div class="w-1/2">
                            <label class="block font-bold mb-1">Min</label>
                            <input type="number" name="scale_min" value="{{ $criterion->scale_min }}" class="w-full px-2.5 py-2 rounded-xl bg-[#FFF7FB] border border-[#DECBE2] font-mono">
                        </div>
                        <div class="w-1/2">
                            <label class="block font-bold mb-1">Max</label>
                            <input type="number" name="scale_max" value="{{ $criterion->scale_max }}" class="w-full px-2.5 py-2 rounded-xl bg-[#FFF7FB] border border-[#DECBE2] font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold text-deep-plum mb-1">Status Rubrik</label>
                        <select name="rubric_status" class="w-full px-3 py-2 rounded-xl bg-[#FFF7FB] border border-[#DECBE2]">
                            <option value="draft" @selected($criterion->rubric_status === 'draft')>draft</option>
                            <option value="approved" @selected($criterion->rubric_status === 'approved')>approved</option>
                        </select>
                    </div>
                    <div>
                        <button type="submit" class="w-full py-2 rounded-full bg-signature-pink text-white font-bold hover:bg-[#d9629b] transition">
                            <span data-submit-label>Simpan {{ $criterion->code }}</span>
                        </button>
                    </div>
                    <div class="sm:col-span-2 lg:col-span-6">
                        <label class="block font-bold text-berry-text mb-1">Deskripsi Kriteria</label>
                        <input type="text" name="description" value="{{ $criterion->description }}" class="w-full px-3 py-1.5 rounded-xl bg-[#FFF7FB] border border-[#DECBE2]">
                    </div>
                </form>

                {{-- Rubric Scales Table --}}
                <div class="overflow-x-auto rounded-xl border border-[#DCE8F6]">
                    <table class="min-w-full text-xs text-left">
                        <thead class="bg-[#EEF7FE] text-[#255075] font-bold">
                            <tr>
                                <th class="px-3 py-2 w-24">Kode Skala</th>
                                <th class="px-3 py-2 w-16">Skor</th>
                                <th class="px-3 py-2">Keterangan Rubrik</th>
                                <th class="px-3 py-2 w-32">Status</th>
                                <th class="px-3 py-2 w-28 text-right">Simpan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-soft-border">
                            @foreach ($criterion->scales as $scale)
                                <tr>
                                    <form action="{{ route('admin.criteria.scales.update', $scale) }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <td class="px-3 py-2">
                                            <input type="text" name="code" value="{{ $scale->code }}" class="w-20 px-2 py-1 rounded-lg border border-soft-border font-mono font-bold">
                                        </td>
                                        <td class="px-3 py-2 font-mono font-bold text-signature-pink">{{ $scale->score }}</td>
                                        <td class="px-3 py-2">
                                            <input type="text" name="label" value="{{ $scale->label }}" class="w-full px-2.5 py-1 rounded-lg border border-soft-border">
                                        </td>
                                        <td class="px-3 py-2">
                                            <select name="status" class="px-2 py-1 rounded-lg border border-soft-border">
                                                <option value="draft" @selected($scale->status === 'draft')>draft</option>
                                                <option value="approved" @selected($scale->status === 'approved')>approved</option>
                                            </select>
                                        </td>
                                        <td class="px-3 py-2 text-right">
                                            <button type="submit" class="px-3 py-1 rounded-full bg-[#FCE8F2] text-deep-plum font-bold hover:bg-signature-pink hover:text-white transition">
                                                <span data-submit-label>Update</span>
                                            </button>
                                        </td>
                                    </form>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    </div>
@endsection
