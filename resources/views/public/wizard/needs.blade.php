@extends('layouts.app')

@section('title', 'Tahap 1: Kenali Kebutuhan & Filter — Find My Match | Cloudie Glow')

@section('content')
    @php
        $currentSkin = old('skin_type', $preference?->skin_type ?? 'oily');
        $currentBudget = (string) old('budget_max_per_100ml', $preference?->budget_max_per_100ml ?? '');
        $savedBrands = array_map('intval', (array) old('preferred_brand_ids', $preference?->preferred_brand_ids ?? []));
        $currentNoBrand = old('no_brand_preference') !== null
            ? (bool) old('no_brand_preference')
            : (bool) ($preference?->no_brand_preference ?? empty($savedBrands));
        $currentMode = old('ranking_mode', $preference?->ranking_mode ?? 'all_products');
    @endphp

    {{-- Wizard Header & Stepper --}}
    <section class="bg-cloudie-hero border-b-2 border-[#DECBE2] py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <a href="{{ route('find-my-match') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#255075] hover:text-signature-pink transition">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    <span>Kembali ke Pengantar Find My Match</span>
                </a>
                <span class="px-3 py-1 rounded-full bg-white border border-[#C5E3FA] text-xs font-bold text-[#255075]">
                    Langkah 1 dari 3 • Kebutuhan &amp; Filter
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 sm:gap-4 text-xs">
                <div class="p-3 rounded-2xl bg-white border-2 border-signature-pink shadow-xs flex items-center gap-2.5">
                    <span class="w-6 h-6 rounded-full bg-signature-pink text-white font-bold flex items-center justify-center shrink-0">1</span>
                    <span class="font-bold text-deep-plum">Kebutuhan &amp; Filter</span>
                </div>
                <div class="p-3 rounded-2xl bg-white/70 border border-[#DCE8F5] flex items-center gap-2.5 text-berry-text">
                    <span class="w-6 h-6 rounded-full bg-[#E3F2FD] text-[#255075] font-bold flex items-center justify-center shrink-0">2</span>
                    <span class="font-medium">{{ $questionCount }} Perbandingan AHP</span>
                </div>
                <div class="p-3 rounded-2xl bg-white/70 border border-[#DCE8F5] flex items-center gap-2.5 text-berry-text">
                    <span class="w-6 h-6 rounded-full bg-pink-mist text-berry-text font-bold flex items-center justify-center shrink-0">3</span>
                    <span class="font-medium">Hasil Rekomendasi</span>
                </div>
            </div>
        </div>
    </section>

    <section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-10">
        @if ($errors->any())
            <div class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm space-y-1">
                <p class="font-bold">Mohon periksa kembali pilihanmu:</p>
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('wizard.needs.save', $consumerSession->session_token) }}"
              method="POST"
              x-data="{
                  skinType: @js($currentSkin),
                  noBrandPref: @js($currentNoBrand),
                  selectedBrands: @js($savedBrands),
                  rankingMode: @js($currentMode),
                  budget: @js($currentBudget),
                  toggleBrand(id) {
                      const idx = this.selectedBrands.indexOf(id);
                      if (idx > -1) {
                          this.selectedBrands.splice(idx, 1);
                      } else {
                          this.selectedBrands.push(id);
                      }
                      this.noBrandPref = this.selectedBrands.length === 0;
                  },
                  clearBrands() {
                      this.selectedBrands = [];
                      this.noBrandPref = true;
                  }
              }"
              class="space-y-8">
            @csrf

            {{-- 1. Skin Condition Identification --}}
            <div class="cloudie-frame rounded-[28px] p-6 sm:p-8 space-y-5">
                <div>
                    <span class="px-3 py-1 rounded-full bg-[#FCE8F2] text-signature-pink text-xs font-bold">Pertanyaan Awal</span>
                    <h1 class="font-editorial text-2xl sm:text-3xl font-bold text-deep-plum mt-2">
                        1. Bagaimana kondisi kulit wajahmu sehari-hari?
                    </h1>
                    <p class="text-xs sm:text-sm text-berry-text mt-1">
                        Pilihan ini membantu memastikan cakupan rekomendasi tetap relevan dan bukan merupakan diagnosis klinis.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    @foreach ([
                        'oily' => ['title' => 'Kulit Berminyak', 'desc' => 'Wajah mudah tampak kilap dan memproduksi sebum berlebih di hampir seluruh area.'],
                        'combination_oily' => ['title' => 'Kombinasi Cenderung Berminyak', 'desc' => 'Area T-zone (dahi, hidung, dagu) mudah berminyak sementara area pipi terasa normal.'],
                        'other' => ['title' => 'Jenis Kulit Lainnya', 'desc' => 'Kulit terasa cenderung kering atau normal tanpa keluhan minyak berlebih.'],
                        'unknown' => ['title' => 'Belum Yakin', 'desc' => 'Masih ingin melihat referensi facial wash yang ringan dan nyaman dipakai.'],
                    ] as $val => $info)
                        <label class="cursor-pointer rounded-2xl p-4 border-2 transition flex items-start gap-3.5"
                               :class="skinType === '{{ $val }}' ? 'bg-[#FFF5FA] border-signature-pink shadow-xs' : 'bg-white border-[#E4D3E2] hover:border-[#C5E3FA]'">
                            <input type="radio" name="skin_type" value="{{ $val }}" x-model="skinType" class="mt-1 accent-[#E879AE]">
                            <div>
                                <span class="block text-sm font-bold text-deep-plum">{{ $info['title'] }}</span>
                                <span class="block text-xs text-berry-text leading-relaxed mt-0.5">{{ $info['desc'] }}</span>
                            </div>
                        </label>
                    @endforeach
                </div>

                <label x-show="skinType !== 'unknown'" class="flex gap-3 items-start rounded-2xl bg-sky-50 p-4 text-sm cursor-pointer">
                    <input type="checkbox" name="filter_by_skin" value="1" :disabled="skinType === 'unknown'"
                           @checked(old('filter_by_skin', $preference?->filter_by_skin)) class="mt-1 accent-[#a33168]">
                    <span><strong>Hanya tampilkan produk dengan klaim jenis kulit yang sesuai</strong>
                        <span class="block mt-1 text-xs leading-relaxed" x-text="skinType === 'other' ? 'Hanya klaim semua jenis kulit. Pilihan lainnya tidak membedakan kulit normal dan kering.' : (skinType === 'oily' ? 'Klaim khusus berminyak, kombinasi dan berminyak, atau semua jenis kulit.' : 'Klaim kombinasi dan berminyak, atau semua jenis kulit.')"></span>
                        <span class="block text-xs mt-1">Filter ini tidak mengubah bobot AHP atau nilai kriteria produk.</span>
                    </span>
                </label>

                {{-- Transparent Scope Notice for 'other' or 'unknown' --}}
                <div x-show="skinType === 'other' || skinType === 'unknown'"
                     x-transition
                     class="p-4 rounded-2xl bg-[#EEF7FE] border border-[#BBDDF8] text-xs sm:text-sm text-[#255075] flex items-start gap-3">
                    <i data-lucide="info" class="w-5 h-5 shrink-0 mt-0.5"></i>
                    <div class="space-y-1">
                        <p class="font-bold">Catatan Ruang Lingkup Dataset Cloudie Glow</p>
                        <p class="leading-relaxed">
                            Seluruh {{ $totalProductsCount }} produk dan rubrik penilaian pada sistem ini disusun khusus untuk <strong>kulit berminyak</strong> (misalnya fokus pada kontrol sebum dan bahan aktif seperti <em>Salicylic Acid</em> atau <em>Niacinamide</em>). Kamu tetap bisa melanjutkan simulasi ini sebagai referensi, namun sesuaikan kembali dengan kenyamanan kulitmu.
                        </p>
                    </div>
                </div>
            </div>

            {{-- 2. Optional Budget Preference per 100 ml (Official C2 Rubric H1–H5) --}}
            <div class="cloudie-frame-pink rounded-[28px] p-6 sm:p-8 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <span class="px-3 py-1 rounded-full bg-[#E3F2FD] text-[#255075] text-xs font-bold">Filter Kriteria C2 (Harga per 100 ml)</span>
                        <h2 class="font-editorial text-2xl font-bold text-deep-plum mt-2">
                            2. Pilih Rentang Anggaran Harga per 100 ml
                        </h2>
                        <p class="text-xs sm:text-sm text-berry-text mt-1">
                            Mengacu langsung pada kategori rentang harga per 100 ml (<strong>H1–H5</strong>) pada rubrik penilaian <strong>C2 (Harga)</strong>.
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    @foreach ([
                        '' => ['title' => 'Semua Rentang', 'sub' => 'H1–H5 (Termasuk ≥ Rp100.000)', 'tag' => 'Skor Cost 1–5'],
                        '25000' => ['title' => 'Di Bawah Rp25.000', 'sub' => 'H1 • Sangat Murah', 'tag' => 'Skor Cost = 1'],
                        '50000' => ['title' => 's.d. Rp49.999', 'sub' => 'H1–H2 • Murah', 'tag' => 'Skor Cost ≤ 2'],
                        '75000' => ['title' => 's.d. Rp74.999', 'sub' => 'H1–H3 • Sedang', 'tag' => 'Skor Cost ≤ 3'],
                        '100000' => ['title' => 's.d. Rp99.999', 'sub' => 'H1–H4 • Mahal', 'tag' => 'Skor Cost ≤ 4'],
                    ] as $bVal => $bMeta)
                        <label class="cursor-pointer rounded-2xl p-3.5 border-2 text-left transition flex flex-col justify-between gap-1.5"
                               :class="budget === '{{ $bVal }}' ? 'bg-signature-pink text-white border-signature-pink shadow-xs' : 'bg-white text-deep-plum border-[#E4D3E2] hover:border-[#C5E3FA]'">
                            <input type="radio" name="budget_max_per_100ml" value="{{ $bVal }}" x-model="budget" class="sr-only">
                            <div>
                                <span class="block text-xs sm:text-sm font-bold">{{ $bMeta['title'] }}</span>
                                <span class="block text-[11px] mt-0.5"
                                      :class="budget === '{{ $bVal }}' ? 'text-white/90' : 'text-berry-text'">
                                    {{ $bMeta['sub'] }}
                                </span>
                            </div>
                            <span class="inline-block self-start px-2 py-0.5 rounded-full text-[10px] font-bold"
                                  :class="budget === '{{ $bVal }}' ? 'bg-white/20 text-white' : 'bg-[#EEF7FE] text-[#255075]'">
                                {{ $bMeta['tag'] }}
                            </span>
                        </label>
                    @endforeach
                </div>

                <div class="p-3.5 rounded-2xl bg-[#F4F9FE] border border-[#C5E3FA] text-xs text-[#255075] leading-relaxed flex flex-wrap items-center gap-x-4 gap-y-1">
                    <span class="font-bold">Acuan Rubrik C2 (Harga per 100 ml):</span>
                    <span><strong>H1</strong> &lt; Rp25.000 (Skor 1)</span>
                    <span>•</span>
                    <span><strong>H2</strong> Rp25.000–Rp49.999 (Skor 2)</span>
                    <span>•</span>
                    <span><strong>H3</strong> Rp50.000–Rp74.999 (Skor 3)</span>
                    <span>•</span>
                    <span><strong>H4</strong> Rp75.000–Rp99.999 (Skor 4)</span>
                    <span>•</span>
                    <span><strong>H5</strong> ≥ Rp100.000 (Skor 5)</span>
                </div>
            </div>

            {{-- 3. Optional Brand Filter --}}
            <div class="cloudie-frame rounded-[28px] p-6 sm:p-8 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <span class="px-3 py-1 rounded-full bg-[#FCE8F2] text-signature-pink text-xs font-bold">Filter Merek (Opsional)</span>
                        <h2 class="font-editorial text-2xl font-bold text-deep-plum mt-2">
                            3. Apakah ada merek tertentu yang ingin kamu tampilkan?
                        </h2>
                        <p class="text-xs sm:text-sm text-berry-text mt-1">
                            Memilih merek hanya membatasi daftar produk yang disaring dan <strong>tidak menambah skor popularitas merek (C4)</strong> secara sepihak.
                        </p>
                    </div>

                    <button type="button"
                            @click="clearBrands()"
                            :class="noBrandPref ? 'bg-[#255075] text-white border-[#255075]' : 'bg-white text-[#255075] border-[#C5E3FA] hover:bg-[#E3F2FD]'"
                            class="w-full sm:w-auto px-4 py-2.5 rounded-full border text-xs font-bold transition shrink-0 cursor-pointer text-center">
                        Semua Merek (Tanpa Preferensi)
                    </button>
                </div>

                <input type="hidden" name="no_brand_preference" :value="noBrandPref ? 1 : 0">

                <div class="flex flex-wrap gap-2 max-h-64 overflow-y-auto p-1">
                    @foreach ($brands as $brand)
                        <label class="cursor-pointer inline-flex items-center gap-2 px-3.5 py-2 rounded-full border text-xs font-semibold transition select-none"
                               :class="selectedBrands.includes({{ $brand->id }}) ? 'bg-[#FCE8F2] border-signature-pink text-deep-plum font-bold shadow-2xs' : 'bg-white border-[#E4D3E2] text-berry-text hover:border-[#C5E3FA]'">
                            <input type="checkbox"
                                   name="preferred_brand_ids[]"
                                   value="{{ $brand->id }}"
                                   :checked="selectedBrands.includes({{ $brand->id }})"
                                   @change="toggleBrand({{ $brand->id }})"
                                   class="accent-[#E879AE] rounded">
                            <span>{{ $brand->name }}</span>
                        </label>
                    @endforeach
                </div>

                <p class="text-xs text-berry-text">
                    <span x-show="noBrandPref">Menampilkan seluruh <strong>{{ $brands->count() }} merek</strong> di katalog Cloudie Glow.</span>
                    <span x-show="!noBrandPref" style="display: none;">
                        <strong x-text="selectedBrands.length"></strong> merek dipilih. Kamu masih bisa mereset filter ini kapan saja di halaman hasil.
                    </span>
                </p>
            </div>

            {{-- 4. Ranking Scope Mode --}}
            <div class="cloudie-frame-pink rounded-[28px] p-6 sm:p-8 space-y-5">
                <div>
                    <span class="px-3 py-1 rounded-full bg-[#E3F2FD] text-[#255075] text-xs font-bold">Mode Perhitungan SAW</span>
                    <h2 class="font-editorial text-2xl font-bold text-deep-plum mt-2">
                        4. Pilih cakupan perangkingan produk
                    </h2>
                    <p class="text-xs sm:text-sm text-berry-text mt-1">
                        Kamu tetap bisa mengganti mode ini secara langsung di halaman hasil nanti tanpa perlu mengisi ulang kuesioner.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <label class="cursor-pointer rounded-2xl p-5 border-2 transition flex items-start gap-3.5"
                           :class="rankingMode === 'all_products' ? 'bg-[#FFF5FA] border-signature-pink shadow-xs' : 'bg-white border-[#E4D3E2] hover:border-[#C5E3FA]'">
                        <input type="radio" name="ranking_mode" value="all_products" x-model="rankingMode" class="mt-1 accent-[#E879AE]">
                        <div class="space-y-1">
                            <span class="inline-flex items-center gap-2 text-sm font-bold text-deep-plum">
                                <span>Ranking Seluruh Produk</span>
                                <span class="px-2 py-0.5 rounded-full bg-[#FCE8F2] text-signature-pink text-[10px] font-bold">Disarankan</span>
                            </span>
                            <p class="text-xs text-berry-text leading-relaxed">
                                Pembagi normalisasi SAW dihitung dari seluruh {{ $totalProductsCount }} produk aktif sehingga skor produk tetap objektif secara keseluruhan, lalu filter merek/anggaran digunakan untuk menyaring daftar yang ditampilkan.
                            </p>
                        </div>
                    </label>

                    <label class="cursor-pointer rounded-2xl p-5 border-2 transition flex items-start gap-3.5"
                           :class="rankingMode === 'filtered_only' ? 'bg-[#F4F9FE] border-[#255075] shadow-xs' : 'bg-white border-[#E4D3E2] hover:border-[#C5E3FA]'">
                        <input type="radio" name="ranking_mode" value="filtered_only" x-model="rankingMode" class="mt-1 accent-[#255075]">
                        <div class="space-y-1">
                            <span class="block text-sm font-bold text-deep-plum">Ranking Pilihan Saya</span>
                            <p class="text-xs text-berry-text leading-relaxed">
                                Produk disaring terlebih dahulu sesuai filter pilihanmu, kemudian pembagi maksimum/minimum SAW dihitung ulang khusus di antara kandidat produk yang lolos filter tersebut.
                            </p>
                        </div>
                    </label>
                </div>
            </div>

            {{-- Footer Navigation --}}
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-2">
                <a href="{{ $consumerSession->ahpSession && $consumerSession->ahpSession->is_consistent ? route('wizard.results', $consumerSession->session_token) : route('find-my-match') }}"
                   class="text-xs sm:text-sm font-bold text-berry-text hover:text-deep-plum transition">
                    ← {{ $consumerSession->ahpSession && $consumerSession->ahpSession->is_consistent ? 'Kembali ke Hasil Rekomendasi' : 'Batal & Kembali' }}
                </a>

                <div class="w-full sm:w-auto flex flex-col sm:flex-row items-center gap-3">
                    @if ($consumerSession->ahpSession && $consumerSession->ahpSession->is_consistent)
                        <button type="submit"
                                name="return_to_results"
                                value="1"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-4 rounded-full bg-[#255075] hover:bg-[#1c3f5e] text-white text-sm font-bold shadow-sm transition cursor-pointer">
                            <i data-lucide="check" class="w-4 h-4"></i>
                            <span>Simpan Filter &amp; Perbarui Hasil</span>
                        </button>
                    @endif

                    <button type="submit"
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-8 py-4 rounded-full bg-signature-pink hover:bg-[#d9629b] text-white text-sm font-bold shadow-md transition cursor-pointer">
                        <span>Lanjut ke {{ $questionCount }} Pertanyaan Prioritas</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
        </form>
    </section>
@endsection
