@extends('layouts.app')

@section('title', 'Tahap 2: '.count($questions).' Pertanyaan Prioritas (AHP) — Find My Match | Cloudie Glow')

@section('content')
    @php
        $oldAnswers = old('answers', $savedAnswers ?? []);
        $initialAnswers = [];
        foreach ($questions as $q) {
            $k = $q['key'];
            $existing = $oldAnswers[$k] ?? null;
            $side = is_array($existing) ? ($existing['selected_side'] ?? '') : '';
            $scale = is_array($existing) && isset($existing['scale']) ? (int) $existing['scale'] : 1;
            if ($side === 'equal') {
                $scale = 1;
            } elseif (in_array($side, ['left', 'right'], true) && ($scale < 2 || $scale > 9)) {
                $scale = 3;
            }
            $initialAnswers[$k] = [
                'selected_side' => $side,
                'scale' => $scale,
            ];
        }

        // Map pair code "C1:C3" to question index (0-based) for clickable inconsistency review jumps
        $questionIndexByPair = [];
        foreach ($questions as $idx => $q) {
            $questionIndexByPair["{$q['left_code']}:{$q['right_code']}"] = $idx;
        }
    @endphp

    {{-- Header & Stepper --}}
    <section class="bg-cloudie-hero border-b-2 border-[#DECBE2] py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <a href="{{ route('wizard.needs', $consumerSession->session_token) }}"
                   class="inline-flex items-center gap-1.5 text-xs font-bold text-[#255075] hover:text-signature-pink transition">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    <span>Kembali ke Pengaturan Filter</span>
                </a>
                <span class="px-3 py-1 rounded-full bg-white border border-[#C5E3FA] text-xs font-bold text-[#255075]">
                    Langkah 2 dari 3 • Perbandingan Prioritas AHP
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 sm:gap-4 text-xs">
                <a href="{{ route('wizard.needs', $consumerSession->session_token) }}"
                   class="p-3 rounded-2xl bg-white/90 border border-[#C5E3FA] flex items-center gap-2.5 text-[#255075] hover:border-signature-pink transition">
                    <span class="w-6 h-6 rounded-full bg-emerald-100 text-emerald-700 font-bold flex items-center justify-center shrink-0">✓</span>
                    <span class="font-semibold">Kebutuhan &amp; Filter</span>
                </a>
                <div class="p-3 rounded-2xl bg-white border-2 border-signature-pink shadow-xs flex items-center gap-2.5">
                    <span class="w-6 h-6 rounded-full bg-signature-pink text-white font-bold flex items-center justify-center shrink-0">2</span>
                    <span class="font-bold text-deep-plum">{{ count($questions) }} Perbandingan AHP</span>
                </div>
                <div class="p-3 rounded-2xl bg-white/70 border border-[#DCE8F5] flex items-center gap-2.5 text-berry-text">
                    <span class="w-6 h-6 rounded-full bg-pink-mist text-berry-text font-bold flex items-center justify-center shrink-0">3</span>
                    <span class="font-medium">Hasil Rekomendasi</span>
                </div>
            </div>
        </div>
    </section>

    <section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-8"
             x-data="{
                 questions: @js($questions),
                 answers: @js($initialAnswers),
                 currentIdx: @js($questionIndexByPair[($inconsistencySuggestions[0]['left'] ?? '') . ':' . ($inconsistencySuggestions[0]['right'] ?? '')] ?? 0),
                 showSummary: false,
                 clientError: '',
                 scaleLabels: {
                     2: { short: '2', text: 'Sedikit mendekati lebih penting' },
                     3: { short: '3', text: 'Sedikit lebih penting' },
                     4: { short: '4', text: 'Antara sedikit hingga lebih penting' },
                     5: { short: '5', text: 'Lebih penting' },
                     6: { short: '6', text: 'Antara lebih hingga jauh lebih penting' },
                     7: { short: '7', text: 'Jauh lebih penting' },
                     8: { short: '8', text: 'Sangat mendekati mutlak lebih penting' },
                     9: { short: '9', text: 'Mutlak lebih penting' }
                 },
                 get currentQ() {
                     return this.questions[this.currentIdx];
                 },
                 get currentAns() {
                     return this.answers[this.currentQ.key];
                 },
                 get answeredCount() {
                     return this.questions.filter(q => ['left', 'equal', 'right'].includes(this.answers[q.key]?.selected_side)).length;
                 },
                 isAnswered(idx) {
                     const q = this.questions[idx];
                     return ['left', 'equal', 'right'].includes(this.answers[q.key]?.selected_side);
                 },
                 selectSide(side) {
                     const key = this.currentQ.key;
                     this.answers[key].selected_side = side;
                     if (side === 'equal') {
                         this.answers[key].scale = 1;
                     } else if (!this.answers[key].scale || this.answers[key].scale < 2) {
                         this.answers[key].scale = 3;
                     }
                     this.clientError = '';
                 },
                 selectScale(val) {
                     const key = this.currentQ.key;
                     this.answers[key].scale = val;
                     this.clientError = '';
                 },
                 jumpTo(idx) {
                     if (idx >= 0 && idx < this.questions.length) {
                         this.currentIdx = idx;
                         this.showSummary = false;
                     }
                 },
                 describeAnswer(q) {
                     const a = this.answers[q.key];
                     if (!a || !['left', 'equal', 'right'].includes(a.selected_side)) {
                         return 'Belum dipilih';
                     }
                     if (a.selected_side === 'equal') {
                         return 'Keduanya sama penting (Skala 1)';
                     }
                     const chosen = a.selected_side === 'left' ? q.left_name : q.right_name;
                     const label = this.scaleLabels[a.scale]?.text ?? ('Skala ' + a.scale);
                     return chosen + ' — ' + label.toLowerCase() + ' (Skala ' + a.scale + ')';
                 },
                 warn(message) {
                     this.clientError = message;
                     this.$dispatch('consultation-warning', message);
                 },
                 nextQuestion() {
                     if (!this.isAnswered(this.currentIdx)) {
                         this.warn('Pilih salah satu kriteria atau Sama Penting sebelum lanjut ke pertanyaan berikutnya.');
                         return;
                     }
                     this.jumpTo(this.currentIdx + 1);
                 },
                 validateBeforeSubmit(event) {
                     if (event.submitter?.formNoValidate) return;
                     if (this.currentIdx !== this.questions.length - 1 || this.showSummary) {
                         event.preventDefault();
                         return;
                     }
                     const missing = this.questions.find(q => !['left', 'equal', 'right'].includes(this.answers[q.key]?.selected_side));
                     if (missing) {
                         event.preventDefault();
                         this.currentIdx = missing.number - 1;
                         this.showSummary = false;
                         this.warn('Pertanyaan #' + missing.number + ' (' + missing.left_name + ' vs ' + missing.right_name + ') belum kamu pilih.');
                     }
                 }
             }">

        @if (session('status'))
            <div class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm font-semibold flex items-center gap-2.5">
                <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->has('answers'))
            <div class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm font-semibold">
                {{ $errors->first('answers') }}
            </div>
        @endif

        <div x-show="clientError" x-transition style="display: none;"
             class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm font-semibold"
             x-text="clientError">
        </div>

        {{-- Friendly Inconsistency Review Card when CR > 0.10 --}}
        @if ($errors->has('inconsistent') || ($ahpSession && ! $ahpSession->is_consistent))
            <div class="mb-8 cloudie-frame-pink rounded-[26px] p-6 sm:p-7 border-2 border-amber-300 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-amber-100 text-amber-800 flex items-center justify-center shrink-0">
                            <i data-lucide="scale" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <h2 class="font-editorial text-xl font-bold text-deep-plum">
                                Perbandinganmu Perlu Sedikit Penyesuaian
                            </h2>
                            <p class="text-xs sm:text-sm text-berry-text mt-0.5">
                                Nilai <em>Consistency Ratio</em> (CR) saat ini adalah
                                <strong class="text-amber-800">{{ number_format((float) ($ahpSession?->cr ?? 0), 4, ',', '.') }}</strong>
                                (batas maksimal metode AHP adalah <strong>0,1000</strong>). Jawabanmu tetap tersimpan utuh dan tidak diubah otomatis oleh sistem.
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('recommendations.general') }}"
                       class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full bg-white border border-[#C5E3FA] text-[#255075] hover:border-signature-pink text-xs font-bold shrink-0">
                        <span>Lihat Rekomendasi Umum</span>
                        <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                    </a>
                </div>

                @if (! empty($inconsistencySuggestions))
                    <div class="p-4 rounded-2xl bg-[#FFF9EB] border border-amber-200 space-y-2.5">
                        <p class="text-xs font-bold text-amber-900">
                            Pasangan pertanyaan yang paling disarankan untuk ditinjau kembali (klik untuk langsung menuju nomor tersebut):
                        </p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($inconsistencySuggestions as $pair)
                                @php
                                    $pairKey = "{$pair['left']}:{$pair['right']}";
                                    $qIdx = $questionIndexByPair[$pairKey] ?? 0;
                                    $qMeta = $questions[$qIdx] ?? null;
                                @endphp
                                @if ($qMeta)
                                    <button type="button"
                                            @click="jumpTo({{ $qIdx }})"
                                            class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full bg-white border border-amber-300 hover:border-signature-pink text-xs font-bold text-deep-plum shadow-2xs transition cursor-pointer">
                                        <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-900">#{{ $qMeta['number'] }}</span>
                                        <span>{{ $qMeta['left_name'] }} vs {{ $qMeta['right_name'] }}</span>
                                    </button>
                                @endif
                            @endforeach
                        </div>
                        <p class="text-[11px] text-amber-800 leading-relaxed">
                            Tips: Jika kamu menilai Kriteria A lebih penting dari B, dan B lebih penting dari C, usahakan A juga tetap lebih penting dari C dengan selisih skala yang tidak bertolak belakang.
                        </p>
                    </div>
                @endif
            </div>
        @endif

        <form action="{{ route('wizard.calculate', $consumerSession->session_token) }}"
              method="POST"
              @submit="validateBeforeSubmit($event)"
              class="space-y-6">
            @csrf

            {{-- Hidden inputs for all 10 pairs so form submission always sends every answer --}}
            @foreach ($questions as $q)
                <input type="hidden"
                       name="answers[{{ $q['key'] }}][selected_side]"
                       :value="answers['{{ $q['key'] }}'].selected_side">
                <input type="hidden"
                       name="answers[{{ $q['key'] }}][scale]"
                       :value="answers['{{ $q['key'] }}'].scale">
            @endforeach

            {{-- Progress Bar & Quick Number Pills --}}
            <div class="cloudie-frame rounded-[26px] p-5 sm:p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#255075]">
                            Progres Kuesioner
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#FCE8F2] text-signature-pink text-xs font-bold">
                            <span x-text="answeredCount"></span> / {{ count($questions) }} Terjawab
                        </span>
                    </div>

                    <button type="button"
                            @click="showSummary = !showSummary"
                            class="inline-flex items-center gap-1.5 text-xs font-bold text-[#255075] hover:text-signature-pink transition cursor-pointer">
                        <i data-lucide="list-checks" class="w-4 h-4"></i>
                        <span x-text="showSummary ? 'Kembali ke Mode Satu-per-Satu' : 'Ringkasan {{ count($questions) }} Jawaban'"></span>
                    </button>
                </div>

                <div class="w-full h-2.5 rounded-full bg-[#EEF4FA] overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-signature-pink to-[#5BA8E6] transition-all duration-300"
                         :style="'width: ' + Math.round((answeredCount / questions.length) * 100) + '%'"></div>
                </div>

                <div class="grid grid-cols-5 sm:flex sm:flex-wrap gap-2 pt-1">
                    <template x-for="(q, idx) in questions" :key="q.key">
                        <button type="button"
                                @click="jumpTo(idx)"
                                :class="currentIdx === idx && !showSummary
                                    ? 'bg-signature-pink text-white border-signature-pink shadow-xs'
                                    : (isAnswered(idx)
                                        ? 'bg-[#E3F2FD] text-[#255075] border-[#BBDDF8]'
                                        : 'bg-white text-berry-text border-[#E4D3E2]')"
                                class="h-9 sm:w-9 sm:h-9 rounded-full border text-xs font-bold transition cursor-pointer flex items-center justify-center"
                                :aria-label="'Pertanyaan ' + q.number">
                            <span x-text="q.number"></span>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Active Step-by-Step Question Card --}}
            <div x-show="!showSummary" class="cloudie-frame-pink rounded-[28px] p-6 sm:p-9 space-y-7">
                <div class="space-y-2 text-center max-w-2xl mx-auto">
                    <span class="inline-block px-3 py-1 rounded-full bg-[#E3F2FD] text-[#255075] text-xs font-bold">
                        Pertanyaan <span x-text="currentQ.number"></span> dari {{ count($questions) }}
                    </span>
                    <h1 class="font-editorial text-2xl sm:text-3xl font-bold text-deep-plum leading-snug"
                        x-text="currentQ.prompt">
                    </h1>
                    <p class="text-xs text-berry-text">
                        Pilih salah satu kriteria yang lebih kamu utamakan, atau pilih <strong>Sama Penting</strong> bila keduanya setara bagimu.
                    </p>
                </div>

                {{-- Left vs Equal vs Right Cards --}}
                <div class="grid grid-cols-1 md:grid-cols-11 gap-4 items-stretch">
                    {{-- Left Criterion --}}
                    <button type="button"
                            @click="selectSide('left')"
                            :class="currentAns.selected_side === 'left'
                                ? 'bg-[#FFF3F9] border-signature-pink ring-2 ring-signature-pink/30 shadow-sm'
                                : 'bg-white border-[#E4D3E2] hover:border-signature-pink'"
                            class="md:col-span-4 rounded-2xl p-5 border-2 text-left transition flex flex-col justify-between gap-3 cursor-pointer">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="px-2.5 py-0.5 rounded-full bg-[#FCE8F2] text-signature-pink text-xs font-bold"
                                      x-text="currentQ.left_code"></span>
                                <span x-show="currentAns.selected_side === 'left'"
                                      class="text-xs font-bold text-signature-pink">✓ Dipilih Lebih Penting</span>
                            </div>
                            <h2 class="font-sans text-base sm:text-lg font-bold text-deep-plum" x-text="currentQ.left_name"></h2>
                            <p class="text-xs text-berry-text leading-relaxed" x-text="currentQ.left_hint"></p>
                        </div>
                    </button>

                    {{-- Equal Option --}}
                    <div class="md:col-span-3 flex items-center justify-center">
                        <button type="button"
                                @click="selectSide('equal')"
                                :class="currentAns.selected_side === 'equal'
                                    ? 'bg-[#255075] text-white border-[#255075] shadow-sm'
                                    : 'bg-[#F4F9FE] text-[#255075] border-[#BBDDF8] hover:bg-[#E3F2FD]'"
                                class="w-full py-4 px-4 rounded-2xl border-2 text-center transition cursor-pointer space-y-1">
                            <span class="block text-sm font-bold">Sama Penting</span>
                            <span class="block text-[11px] opacity-85">Skala 1 : 1</span>
                        </button>
                    </div>

                    {{-- Right Criterion --}}
                    <button type="button"
                            @click="selectSide('right')"
                            :class="currentAns.selected_side === 'right'
                                ? 'bg-[#FFF3F9] border-signature-pink ring-2 ring-signature-pink/30 shadow-sm'
                                : 'bg-white border-[#E4D3E2] hover:border-signature-pink'"
                            class="md:col-span-4 rounded-2xl p-5 border-2 text-left transition flex flex-col justify-between gap-3 cursor-pointer">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="px-2.5 py-0.5 rounded-full bg-[#E3F2FD] text-[#255075] text-xs font-bold"
                                      x-text="currentQ.right_code"></span>
                                <span x-show="currentAns.selected_side === 'right'"
                                      class="text-xs font-bold text-signature-pink">✓ Dipilih Lebih Penting</span>
                            </div>
                            <h2 class="font-sans text-base sm:text-lg font-bold text-deep-plum" x-text="currentQ.right_name"></h2>
                            <p class="text-xs text-berry-text leading-relaxed" x-text="currentQ.right_hint"></p>
                        </div>
                    </button>
                </div>

                {{-- Intensity Scale 2..9 (shown when Left or Right is chosen) --}}
                <div x-show="currentAns.selected_side === 'left' || currentAns.selected_side === 'right'"
                     x-transition
                     class="p-5 rounded-2xl bg-[#F8FBFF] border border-[#C5E3FA] space-y-4">
                    <div class="text-center space-y-1">
                        <p class="text-xs sm:text-sm font-bold text-deep-plum">
                            Seberapa jauh lebih penting
                            <span class="text-signature-pink"
                                  x-text="currentAns.selected_side === 'left' ? currentQ.left_name : currentQ.right_name"></span>
                            dibandingkan
                            <span class="text-[#255075]"
                                  x-text="currentAns.selected_side === 'left' ? currentQ.right_name : currentQ.left_name"></span>?
                        </p>
                        <p class="text-xs text-berry-text">
                            Sistem otomatis menghitung nilai kebalikannya (tanpa perlu mengetik pecahan manual).
                        </p>
                    </div>

                    <div class="grid grid-cols-1 min-[400px]:grid-cols-2 lg:grid-cols-4 gap-2.5">
                        <template x-for="s in [2, 3, 4, 5, 6, 7, 8, 9]" :key="s">
                            <button type="button"
                                    @click="selectScale(s)"
                                    :class="currentAns.scale === s
                                        ? 'bg-signature-pink text-white border-signature-pink shadow-xs'
                                        : 'bg-white text-deep-plum border-[#DCE8F5] hover:border-signature-pink'"
                                    class="p-3 rounded-xl border text-left transition cursor-pointer">
                                <span class="block text-sm font-bold" x-text="'Skala ' + s"></span>
                                <span class="block text-[11px] leading-snug mt-0.5 opacity-90 break-words"
                                      x-text="scaleLabels[s].text"></span>
                            </button>
                        </template>
                    </div>
                </div>

                {{-- Prev / Next Navigation inside Wizard --}}
                <div class="flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-3 pt-4 border-t border-soft-border">
                    <button type="button"
                            @click="if (currentIdx > 0) currentIdx--"
                            :disabled="currentIdx === 0"
                            :class="currentIdx === 0 ? 'opacity-40 cursor-not-allowed' : 'hover:border-signature-pink cursor-pointer'"
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-full bg-white border border-[#D8CBE2] text-xs font-bold text-deep-plum transition">
                        <span>← Sebelumnya</span>
                    </button>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                        <button type="submit"
                                formaction="{{ route('wizard.ahp.draft', $consumerSession->session_token) }}"
                                formnovalidate
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-full bg-[#EEF7FE] border border-[#BBDDF8] text-xs font-bold text-[#255075] hover:bg-[#C5E3FA] transition cursor-pointer">
                            <span>Simpan Sementara</span>
                        </button>

                        <button type="button"
                                x-show="currentIdx < questions.length - 1"
                                @click="nextQuestion()"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-full bg-deep-plum hover:bg-berry-text text-white text-xs font-bold transition cursor-pointer">
                            <span>Pertanyaan Berikutnya →</span>
                        </button>

                        <button type="button"
                                x-show="currentIdx === questions.length - 1"
                                @click="showSummary = true"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-full bg-[#255075] hover:bg-[#1c3f5e] text-white text-xs font-bold transition cursor-pointer">
                            <span>Tinjau Ringkasan {{ count($questions) }} Jawaban →</span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Summary Review Drawer / Panel of All 10 Answers --}}
            <div x-show="showSummary" style="display: none;" class="cloudie-frame rounded-[28px] p-6 sm:p-8 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <span class="px-3 py-1 rounded-full bg-[#E3F2FD] text-[#255075] text-xs font-bold">Ringkasan Jawaban</span>
                        <h2 class="font-editorial text-2xl font-bold text-deep-plum mt-2">
                            Periksa Kembali {{ count($questions) }} Perbandingan Prioritasmu
                        </h2>
                    </div>
                    <button type="button"
                            @click="showSummary = false"
                            class="text-xs font-bold text-signature-pink hover:underline cursor-pointer">
                        ← Kembali ke Tampilan Kartu
                    </button>
                </div>

                <div class="divide-y divide-soft-border rounded-2xl border border-[#E4D3E2] bg-white overflow-hidden">
                    <template x-for="(q, idx) in questions" :key="q.key">
                        <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-pink-mist/30 transition">
                            <div class="space-y-0.5">
                                <p class="text-xs font-bold text-berry-text">
                                    Pertanyaan #<span x-text="q.number"></span> •
                                    <span class="text-deep-plum" x-text="q.left_name + ' vs ' + q.right_name"></span>
                                </p>
                                <p class="text-xs sm:text-sm font-semibold"
                                   :class="isAnswered(idx) ? 'text-[#255075]' : 'text-rose-600'"
                                   x-text="describeAnswer(q)">
                                </p>
                            </div>
                            <button type="button"
                                    @click="jumpTo(idx)"
                                    class="self-start sm:self-center px-3.5 py-1.5 rounded-full bg-[#F4F9FE] border border-[#C5E3FA] text-xs font-bold text-[#255075] hover:border-signature-pink transition cursor-pointer">
                                Ubah
                            </button>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Final Calculate CTA Bar --}}
            <div x-show="currentIdx === questions.length - 1 && !showSummary" style="display: none;"
                 class="cloudie-frame rounded-[24px] p-5 flex flex-col sm:flex-row items-center justify-between gap-4 text-center sm:text-left">
                <div class="text-xs text-berry-text leading-relaxed">
                    Pastikan seluruh <strong>{{ count($questions) }} pasangan kriteria</strong> sudah terisi sebelum menghitung bobot AHP dan skor rekomendasi SAW.
                </div>
                <button type="submit"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-8 py-3.5 rounded-full bg-signature-pink hover:bg-[#d9629b] text-white text-sm font-bold shadow-md transition cursor-pointer shrink-0">
                    <i data-lucide="calculator" class="w-4 h-4"></i>
                    <span>Hitung Rekomendasi Saya</span>
                </button>
            </div>
        </form>
    </section>
@endsection
