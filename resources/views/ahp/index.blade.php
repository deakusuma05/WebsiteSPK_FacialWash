@extends('layouts.app')

@section('title', 'Input Perbandingan Berpasangan AHP — Cloudie Glow')

@section('content')
    <section class="bg-cloudie-hero border-b-2 border-[#DECBE2] py-10 sm:py-12">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div class="space-y-3 max-w-3xl">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white border border-[#C5E3FA] text-xs font-bold uppercase tracking-wider text-[#255075]">
                        <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5 text-signature-pink"></i>
                        Phase 4 • Mesin Perhitungan AHP Individual
                    </span>
                    <h1 class="font-editorial text-3xl sm:text-4xl font-bold text-deep-plum leading-tight">
                        Perbandingan Berpasangan Kriteria <span class="italic text-signature-pink">AHP</span>
                    </h1>
                    <p class="text-sm sm:text-base text-berry-text leading-relaxed">
                        Tentukan tingkat kepentingan relatif antar <strong>5 kriteria utama</strong> untuk memilih facial wash versi prioritas Anda sendiri. Isi seluruh <strong>10 pasangan perbandingan</strong> menggunakan skala Saaty 1–9. Tidak perlu login — seluruh input &amp; bobot tersimpan khusus untuk sesi Anda.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <a href="{{ route('find-my-match') }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-white text-[#255075] border border-[#C5E3FA] text-xs sm:text-sm font-semibold hover:border-signature-pink hover:text-signature-pink transition">
                        <i data-lucide="wand-sparkles" class="w-4 h-4 text-signature-pink"></i>
                        <span>Mode Wizard &amp; Filter Merek</span>
                    </a>

                    @if ($hasExistingResult)
                        <a href="{{ route('ahp.summary') }}"
                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-white text-[#255075] border border-[#BBDDF8] text-xs sm:text-sm font-semibold hover:border-signature-pink hover:text-signature-pink transition">
                            <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
                            <span>Lihat Ringkasan Terakhir</span>
                        </a>
                    @endif

                    @if ($hasExistingResult || ! empty($savedPairs))
                        <form action="{{ route('ahp.reset') }}" method="POST">
                            @csrf
                            <button type="submit"
                                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-pink-mist text-deep-plum border border-soft-border text-xs sm:text-sm font-semibold hover:border-signature-pink transition cursor-pointer">
                                <i data-lucide="rotate-ccw" class="w-4 h-4 text-signature-pink"></i>
                                <span>Mulai Perhitungan Baru</span>
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 space-y-8">
        {{-- Session & Validation Alerts --}}
        @if (session('ahp_notice'))
            <div class="rounded-2xl bg-[#EEF7FE] border border-[#BBDDF8] px-5 py-4 text-sm text-[#255075] flex items-start gap-3">
                <i data-lucide="info" class="w-5 h-5 text-[#3A7BB8] shrink-0 mt-0.5"></i>
                <span>{{ session('ahp_notice') }}</span>
            </div>
        @endif

        @if ($hasExistingResult && $existingIsConsistent === false)
            <div class="rounded-2xl bg-rose-50 border border-rose-200 px-5 py-4 text-sm text-rose-800 flex items-start gap-3">
                <i data-lucide="alert-triangle" class="w-5 h-5 text-rose-600 shrink-0 mt-0.5"></i>
                <div>
                    <p class="font-bold">Penilaian sebelumnya belum konsisten (CR &gt; 0,10).</p>
                    <p class="text-xs sm:text-sm mt-0.5">Silakan sesuaikan jawaban di bawah ini lalu kirim ulang untuk menghitung ulang bobot dan Consistency Ratio.</p>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-2xl bg-rose-50 border border-rose-200 px-5 py-4 text-sm text-rose-800 space-y-2">
                <div class="flex items-center gap-2 font-bold">
                    <i data-lucide="alert-circle" class="w-5 h-5 text-rose-600 shrink-0"></i>
                    <span>Mohon periksa kembali isian formulir AHP Anda:</span>
                </div>
                <ul class="list-disc list-inside text-xs sm:text-sm space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Five Fixed Criteria Overview + Saaty 1-9 Guide --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-5 cloudie-frame-pink rounded-[24px] p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-editorial text-xl font-bold text-deep-plum">5 Kriteria AHP</h2>
                    <span class="px-2.5 py-1 rounded-full bg-pink-mist border border-soft-border text-[11px] font-bold text-berry-text">
                        Matriks 5 × 5
                    </span>
                </div>
                <ul class="space-y-2.5">
                    @foreach ($criteria as $item)
                        <li class="flex items-start gap-3 p-3 rounded-2xl bg-pink-mist/55 border border-soft-border">
                            <span class="px-2.5 py-1 rounded-xl bg-white border border-[#F4CFE2] text-xs font-bold text-signature-pink shrink-0">
                                {{ $item['code'] }}
                            </span>
                            <div>
                                <p class="text-sm font-bold text-deep-plum">{{ $item['name'] }}</p>
                                <p class="text-xs text-berry-text mt-0.5">{{ $item['description'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="lg:col-span-7 cloudie-frame rounded-[24px] p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-editorial text-xl font-bold text-deep-plum">Panduan Skala Saaty (1–9)</h2>
                    <span class="px-2.5 py-1 rounded-full bg-[#EEF7FE] border border-[#BBDDF8] text-[11px] font-bold text-[#255075]">
                        Otomatis Resiprokal (1/x)
                    </span>
                </div>
                <p class="text-xs sm:text-sm text-berry-text leading-relaxed">
                    Anda cukup mengisi <strong>satu nilai</strong> per pasangan. Jika Anda memilih kriteria kiri lebih penting dengan nilai <strong>3</strong>, sistem otomatis mengisi kebalikannya <strong>1/3</strong> pada matriks 5 × 5, dengan diagonal utama bernilai <strong>1</strong>.
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    @foreach ($saatyScales as $value => $label)
                        <div class="p-2.5 rounded-xl border {{ $value === 1 ? 'bg-[#EEF7FE] border-[#BBDDF8]' : 'bg-[#FFF9FC] border-[#F4CFE2]' }}">
                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-white border border-soft-border text-xs font-bold {{ $value === 1 ? 'text-[#255075]' : 'text-signature-pink' }} mr-1.5">
                                {{ $value }}
                            </span>
                            <span class="text-xs font-medium text-deep-plum">{{ $label }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Pairwise Comparison Form (10 Pairs) --}}
        @php
            $initialState = [];
            foreach ($pairDefinitions as $def) {
                $key = $def['key'];
                $oldSide = old("pairs.{$key}.selected_side", $savedPairs[$key]['selected_side'] ?? '');
                $oldScale = old("pairs.{$key}.scale", $savedPairs[$key]['scale'] ?? '');
                $initialState[$key] = [
                    'side' => is_string($oldSide) ? $oldSide : '',
                    'scale' => $oldScale !== '' && $oldScale !== null ? (string) $oldScale : '',
                ];
            }
        @endphp

        <form action="{{ route('ahp.calculate') }}"
              method="POST"
              x-data="{
                  pairs: @js($initialState),
                  scaleLabels: @js($saatyScales),
                  setSide(key, side) {
                      this.pairs[key].side = side;
                      if (side === 'equal') {
                          this.pairs[key].scale = '1';
                      } else if (this.pairs[key].scale === '1') {
                          this.pairs[key].scale = '';
                      }
                  },
                  setScale(key, val) {
                      this.pairs[key].scale = String(val);
                  },
                  isPairComplete(key) {
                      const p = this.pairs[key];
                      if (!p || !p.side) return false;
                      if (p.side === 'equal') return true;
                      const n = Number(p.scale);
                      return Number.isInteger(n) && n >= 1 && n <= 9;
                  },
                  get completedCount() {
                      return Object.keys(this.pairs).filter(k => this.isPairComplete(k)).length;
                  }
              }"
              class="space-y-6">
            @csrf

            {{-- Sticky Progress Header --}}
            <div class="cloudie-frame rounded-[24px] p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="font-editorial text-2xl font-bold text-deep-plum">10 Pasangan Perbandingan Kriteria</h2>
                    <p class="text-xs sm:text-sm text-berry-text mt-0.5">
                        Seluruh 10 pasangan wajib diisi sebelum perhitungan AHP dijalankan.
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <div class="text-right">
                        <span class="text-xs text-berry-text block">Progres Pengisian</span>
                        <span class="text-sm font-bold text-deep-plum">
                            <span x-text="completedCount">0</span> / 10 Pasangan Terisi
                        </span>
                    </div>
                    <div class="w-28 h-2.5 rounded-full bg-pink-mist overflow-hidden border border-soft-border">
                        <div class="h-full bg-signature-pink transition-all duration-300"
                             :style="`width: ${(completedCount / 10) * 100}%`"></div>
                    </div>
                </div>
            </div>

            <div class="space-y-5">
                @foreach ($pairDefinitions as $def)
                    @php
                        $key = $def['key'];
                        $hasFieldError = $errors->has("pairs.{$key}") || $errors->has("pairs.{$key}.selected_side") || $errors->has("pairs.{$key}.scale");
                    @endphp

                    <div class="cloudie-frame rounded-[24px] p-5 sm:p-6 space-y-4 {{ $hasFieldError ? 'border-rose-400 ring-2 ring-rose-100' : '' }}">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-soft-border pb-3">
                            <div class="flex items-center gap-2.5">
                                <span class="px-2.5 py-1 rounded-full bg-pink-mist border border-[#F4CFE2] text-xs font-bold text-signature-pink">
                                    Pasangan {{ $def['index'] }} / 10
                                </span>
                                <h3 class="font-sans text-sm sm:text-base font-bold text-deep-plum">
                                    {{ $def['left_code'] }} ({{ $def['left_name'] }})
                                    <span class="text-berry-text font-normal mx-1">dibandingkan</span>
                                    {{ $def['right_code'] }} ({{ $def['right_name'] }})
                                </h3>
                            </div>

                            <span x-show="isPairComplete('{{ $key }}')"
                                  style="display: none;"
                                  class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-[11px] font-bold text-emerald-700">
                                <i data-lucide="check" class="w-3 h-3"></i>
                                Lengkap
                            </span>
                        </div>

                        {{-- Step A: Direction Selector --}}
                        <div class="space-y-2">
                            <p class="text-xs font-bold uppercase tracking-wide text-berry-text">
                                1. Pilih kriteria yang lebih penting
                            </p>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <label class="cursor-pointer rounded-2xl border p-3.5 transition flex items-center gap-3"
                                       :class="pairs['{{ $key }}'].side === 'left' ? 'bg-[#FFF2F8] border-signature-pink shadow-xs' : 'bg-white border-soft-border hover:border-signature-pink/60'">
                                    <input type="radio"
                                           name="pairs[{{ $key }}][selected_side]"
                                           value="left"
                                           x-model="pairs['{{ $key }}'].side"
                                           @change="setSide('{{ $key }}', 'left')"
                                           class="accent-[#E879AE] w-4 h-4">
                                    <div>
                                        <span class="text-xs font-bold text-signature-pink block">{{ $def['left_code'] }} Lebih Penting</span>
                                        <span class="text-xs sm:text-sm font-semibold text-deep-plum">{{ $def['left_name'] }}</span>
                                    </div>
                                </label>

                                <label class="cursor-pointer rounded-2xl border p-3.5 transition flex items-center gap-3"
                                       :class="pairs['{{ $key }}'].side === 'equal' ? 'bg-[#EEF7FE] border-[#4A8BC2] shadow-xs' : 'bg-white border-soft-border hover:border-[#4A8BC2]/60'">
                                    <input type="radio"
                                           name="pairs[{{ $key }}][selected_side]"
                                           value="equal"
                                           x-model="pairs['{{ $key }}'].side"
                                           @change="setSide('{{ $key }}', 'equal')"
                                           class="accent-[#255075] w-4 h-4">
                                    <div>
                                        <span class="text-xs font-bold text-[#255075] block">Sama Penting (1)</span>
                                        <span class="text-xs text-berry-text">Keduanya setara</span>
                                    </div>
                                </label>

                                <label class="cursor-pointer rounded-2xl border p-3.5 transition flex items-center gap-3"
                                       :class="pairs['{{ $key }}'].side === 'right' ? 'bg-[#FFF2F8] border-signature-pink shadow-xs' : 'bg-white border-soft-border hover:border-signature-pink/60'">
                                    <input type="radio"
                                           name="pairs[{{ $key }}][selected_side]"
                                           value="right"
                                           x-model="pairs['{{ $key }}'].side"
                                           @change="setSide('{{ $key }}', 'right')"
                                           class="accent-[#E879AE] w-4 h-4">
                                    <div>
                                        <span class="text-xs font-bold text-signature-pink block">{{ $def['right_code'] }} Lebih Penting</span>
                                        <span class="text-xs sm:text-sm font-semibold text-deep-plum">{{ $def['right_name'] }}</span>
                                    </div>
                                </label>
                            </div>
                        </div>

                        {{-- Step B: Saaty Scale 1-9 Selector --}}
                        <div class="space-y-2" x-show="pairs['{{ $key }}'].side === 'left' || pairs['{{ $key }}'].side === 'right'">
                            <p class="text-xs font-bold uppercase tracking-wide text-berry-text">
                                2. Tentukan tingkat kepentingan (Skala Saaty 2–9)
                            </p>
                            <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2">
                                @foreach ($saatyScales as $scaleVal => $scaleText)
                                    @if ($scaleVal >= 2)
                                        <button type="button"
                                                @click="setScale('{{ $key }}', {{ $scaleVal }})"
                                                title="{{ $scaleVal }} — {{ $scaleText }}"
                                                class="px-3 py-2.5 rounded-xl border text-left transition cursor-pointer"
                                                :class="pairs['{{ $key }}'].scale === '{{ $scaleVal }}'
                                                    ? 'bg-signature-pink text-white border-signature-pink shadow-xs'
                                                    : 'bg-pink-mist/40 text-deep-plum border-soft-border hover:border-signature-pink'">
                                            <span class="text-sm font-bold block">{{ $scaleVal }}</span>
                                            <span class="text-[10px] leading-tight block opacity-90 line-clamp-2">{{ $scaleText }}</span>
                                        </button>
                                    @endif
                                @endforeach
                            </div>
                        </div>

                        {{-- Hidden input synced with Alpine so scale submits reliably for equal (=1) or selected scale --}}
                        <input type="hidden" name="pairs[{{ $key }}][scale]" :value="pairs['{{ $key }}'].side === 'equal' ? '1' : pairs['{{ $key }}'].scale">

                        {{-- Live Reciprocal Matrix Preview --}}
                        <div class="rounded-xl bg-[#F8FBFF] border border-[#DCE8F6] px-4 py-2.5 text-xs text-[#255075] flex flex-wrap items-center justify-between gap-2">
                            <template x-if="!pairs['{{ $key }}'].side">
                                <span class="text-berry-text">Pilih sisi kepentingan terlebih dahulu untuk melihat pratinjau nilai matriks.</span>
                            </template>
                            <template x-if="pairs['{{ $key }}'].side === 'equal'">
                                <span>
                                    <strong>{{ $def['left_code'] }} vs {{ $def['right_code'] }} = 1</strong>
                                    (Sama penting • Otomatis {{ $def['right_code'] }} vs {{ $def['left_code'] }} = <strong>1</strong>)
                                </span>
                            </template>
                            <template x-if="pairs['{{ $key }}'].side === 'left' && pairs['{{ $key }}'].scale">
                                <span>
                                    <strong>{{ $def['left_code'] }}</strong> dinilai <strong x-text="pairs['{{ $key }}'].scale"></strong> (<span x-text="scaleLabels[pairs['{{ $key }}'].scale]"></span>) dibanding <strong>{{ $def['right_code'] }}</strong>
                                    • Matriks: <strong>{{ $def['left_code'] }}→{{ $def['right_code'] }} = <span x-text="pairs['{{ $key }}'].scale"></span></strong>, otomatis <strong>{{ $def['right_code'] }}→{{ $def['left_code'] }} = 1/<span x-text="pairs['{{ $key }}'].scale"></span></strong>
                                </span>
                            </template>
                            <template x-if="pairs['{{ $key }}'].side === 'right' && pairs['{{ $key }}'].scale">
                                <span>
                                    <strong>{{ $def['right_code'] }}</strong> dinilai <strong x-text="pairs['{{ $key }}'].scale"></strong> (<span x-text="scaleLabels[pairs['{{ $key }}'].scale]"></span>) dibanding <strong>{{ $def['left_code'] }}</strong>
                                    • Matriks: <strong>{{ $def['left_code'] }}→{{ $def['right_code'] }} = 1/<span x-text="pairs['{{ $key }}'].scale"></span></strong>, otomatis <strong>{{ $def['right_code'] }}→{{ $def['left_code'] }} = <span x-text="pairs['{{ $key }}'].scale"></span></strong>
                                </span>
                            </template>
                            <template x-if="(pairs['{{ $key }}'].side === 'left' || pairs['{{ $key }}'].side === 'right') && !pairs['{{ $key }}'].scale">
                                <span class="text-amber-700 font-semibold">Pilih nilai skala Saaty (2–9) di atas untuk melengkapi pasangan ini.</span>
                            </template>
                        </div>

                        @if ($hasFieldError)
                            <div class="text-xs font-semibold text-rose-600 space-y-0.5">
                                @foreach (["pairs.{$key}", "pairs.{$key}.selected_side", "pairs.{$key}.scale"] as $errKey)
                                    @error($errKey)
                                        <p>{{ $message }}</p>
                                    @enderror
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Submit Action Footer --}}
            <div class="cloudie-frame-pink rounded-[26px] p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1">
                    <p class="text-sm font-bold text-deep-plum">Siap Menghitung Bobot Prioritas AHP?</p>
                    <p class="text-xs text-berry-text">
                        Sistem akan membentuk matriks 5 × 5, menghitung bobot prioritas, λ<sub>max</sub>, CI, serta menguji Consistency Ratio (CR ≤ 0,10).
                    </p>
                </div>

                <button type="submit"
                        class="inline-flex items-center justify-center gap-2.5 px-7 py-3.5 rounded-full bg-signature-pink text-white text-sm sm:text-base font-semibold shadow-[0_10px_24px_-6px_rgba(232,121,174,0.65)] hover:bg-[#d9629b] transition cursor-pointer shrink-0">
                    <i data-lucide="calculator" class="w-4 h-4"></i>
                    <span>Hitung Bobot &amp; Uji Konsistensi</span>
                </button>
            </div>
        </form>
    </section>
@endsection
