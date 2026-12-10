@extends('layouts.admin')

@section('title', 'Import / Export Data — Admin Cloudie Glow')
@section('heading', '21. Import & Export Data Excel (.xlsx) / CSV')

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Export Section --}}
        <div class="bg-white rounded-[22px] border border-[#E4D3E2] p-6 shadow-xs space-y-5">
            <div>
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#E3F2FD] text-[#255075]">Export Resmi</span>
                <h2 class="font-editorial text-xl font-bold text-deep-plum mt-2">Unduh Hasil Sesi SAW &amp; Matriks Keputusan</h2>
                <p class="text-xs text-berry-text mt-1">Seluruh file ekspor dibuat langsung dari snapshot sesi yang dipilih menggunakan OpenSpout.</p>
            </div>

            <div class="space-y-3 text-xs">
                <p class="font-bold text-deep-plum">A. Ekspor Hasil Lengkap Sesi SAW (Multi-Sheet .XLSX / .CSV)</p>
                @foreach ($sawSessions as $saw)
                    <div class="p-3.5 rounded-xl bg-[#FFF9FC] border border-[#F2D5E4] flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-bold text-deep-plum truncate">{{ $saw->session_code }}</p>
                            <p class="text-[11px] text-berry-text truncate">{{ $saw->name }}</p>
                        </div>
                        <div class="flex gap-1.5 shrink-0">
                            <a href="{{ route('admin.export.saw', [$saw, 'format' => 'xlsx']) }}"
                               class="px-3 py-1.5 rounded-full bg-signature-pink text-white font-bold hover:bg-[#d9629b] transition">
                                .XLSX
                            </a>
                            <a href="{{ route('admin.export.saw', [$saw, 'format' => 'csv']) }}"
                               class="px-3 py-1.5 rounded-full bg-[#EEF7FE] text-[#255075] border border-[#C5E3FA] font-bold">
                                .CSV
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="pt-4 border-t border-soft-border space-y-2 text-xs">
                <p class="font-bold text-deep-plum">B. Ekspor / Template Matriks Keputusan Aktif ({{ $currentVersion?->version_code }})</p>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('admin.export.matrix', ['format' => 'xlsx']) }}"
                       class="px-4 py-2 rounded-full bg-[#255075] text-white font-bold">
                        Unduh Template Matriks .XLSX
                    </a>
                    <a href="{{ route('admin.export.matrix', ['format' => 'csv']) }}"
                       class="px-4 py-2 rounded-full bg-[#EEF7FE] text-[#255075] border border-[#C5E3FA] font-bold">
                        Unduh Template Matriks .CSV
                    </a>
                </div>
            </div>
        </div>

        {{-- Import Section --}}
        <div class="bg-white rounded-[22px] border border-[#E4D3E2] p-6 shadow-xs space-y-5 h-fit">
            <div>
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#FCE8F2] text-signature-pink">Import Tervalidasi</span>
                <h2 class="font-editorial text-xl font-bold text-deep-plum mt-2">Impor Pembaruan Matriks Keputusan (.XLSX / .CSV)</h2>
                <p class="text-xs text-berry-text mt-1">
                    Gunakan template di samping dengan header kolom <code>code, name, brand, C1, C2, C3, C4, C5</code>. Seluruh baris divalidasi terhadap skala rubrik dalam transaksi atomik.
                </p>
            </div>

            <form action="{{ route('admin.import.matrix') }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block font-bold mb-1">Target Versi Dataset *</label>
                    <select name="dataset_version_id" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#FFF7FB] border border-[#DECBE2]">
                        @foreach ($datasetVersions as $ver)
                            <option value="{{ $ver->id }}" @selected($currentVersion?->id === $ver->id)>
                                {{ $ver->version_code }} — {{ $ver->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold mb-1">Pilih File (.xlsx atau .csv) *</label>
                    <input type="file" name="import_file" accept=".xlsx,.csv" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-[#FFF7FB] border border-[#DECBE2]">
                </div>

                <button type="submit" class="w-full py-3 rounded-full bg-signature-pink text-white font-bold hover:bg-[#d9629b] transition">
                    <span data-submit-label>Validasi &amp; Impor Matriks Keputusan</span>
                </button>
            </form>
        </div>
    </div>
@endsection
