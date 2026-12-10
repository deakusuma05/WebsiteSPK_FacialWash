@extends('layouts.app')

@section('title', 'Pertanyaan Umum (FAQ) — Cloudie Glow')

@section('content')
    <section class="bg-cloudie-hero border-b-2 border-[#DECBE2] py-12">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <span class="inline-block px-3 py-1 rounded-full bg-white border border-[#C5E3FA] text-xs font-bold uppercase tracking-wider text-[#255075]">
                Help &amp; FAQ
            </span>
            <h1 class="font-editorial text-3xl sm:text-4xl font-bold text-deep-plum mt-2">
                Tanya Jawab Seputar Cloudie Glow
            </h1>
            <p class="text-sm text-berry-text mt-2 max-w-2xl mx-auto">
                Penjelasan singkat mengenai ruang lingkup kulit berminyak, cara perhitungan AHP–SAW, dan cara membaca hasil rekomendasi.
            </p>
        </div>
    </section>

    <section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-10">
        <div x-data="{ openIdx: 0 }" class="space-y-4">
            @foreach ($faqs as $idx => $faq)
                <div class="cloudie-frame rounded-[20px] overflow-hidden">
                    <button type="button"
                            @click="openIdx = (openIdx === {{ $idx }} ? null : {{ $idx }})"
                            :aria-expanded="openIdx === {{ $idx }}"
                            class="w-full px-6 py-4 text-left flex items-center justify-between gap-4 bg-white">
                        <span class="text-sm sm:text-base font-bold text-deep-plum">{{ $faq['q'] }}</span>
                        <span class="w-8 h-8 rounded-full bg-[#E3F2FD] text-[#255075] border border-[#C5E3FA] flex items-center justify-center shrink-0 transition-transform duration-200"
                              :class="openIdx === {{ $idx }} ? 'rotate-180 bg-signature-pink text-white border-signature-pink' : ''">
                            <i data-lucide="chevron-down" class="w-4 h-4"></i>
                        </span>
                    </button>
                    <div x-show="openIdx === {{ $idx }}" x-transition style="{{ $idx === 0 ? '' : 'display: none;' }}" class="px-6 pb-5 text-sm text-berry-text leading-relaxed border-t border-soft-border bg-[#FCFAFE] pt-3.5">
                        {{ $faq['a'] }}
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endsection
