@extends('layouts.app')

@section('title', 'Find My Match — Konsultasi Personal Facial Wash | Cloudie Glow')

@section('content')
    {{-- Hero & Scope Overview --}}
    <section class="bg-cloudie-hero border-b-2 border-[#DECBE2] py-12 sm:py-16">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-7 space-y-5">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white border border-[#BBDDF8] text-xs font-bold text-[#255075] shadow-xs">
                        <i data-lucide="wand-sparkles" class="w-3.5 h-3.5 text-signature-pink"></i>
                        <span>Konsultasi Personal • Tanpa Perlu Login</span>
                    </div>

                    <h1 class="font-editorial text-3xl sm:text-5xl font-bold text-deep-plum leading-tight">
                        Temukan <span class="text-signature-pink italic">Facial Wash</span> yang Paling Pas dengan Prioritasmu
                    </h1>

                    <p class="text-sm sm:text-base text-berry-text leading-relaxed max-w-2xl">
                        Mana yang lebih penting buatmu, kandungan aktif atau harga? Bandingkan prioritasmu satu per satu, lalu lihat produk yang paling sesuai dari <strong>{{ $productsCount }} produk</strong> di katalog kami.
                    </p>
                    <div class="flex flex-wrap gap-2 text-xs font-semibold text-[#255075]">
                        <span class="rounded-full bg-white/80 px-3 py-2">{{ $criteria->count() }} kriteria</span>
                        <span class="rounded-full bg-white/80 px-3 py-2">{{ intdiv($criteria->count() * ($criteria->count() - 1), 2) }} pertanyaan AHP</span>
                        <span class="rounded-full bg-white/80 px-3 py-2">Bisa disimpan sementara</span>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-3 pt-1">
                        <form action="{{ route('wizard.start') }}" method="POST" class="w-full sm:w-auto">
                            @csrf
                            <button type="submit"
                                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-7 py-3.5 rounded-full bg-signature-pink hover:bg-[#d9629b] text-white text-sm font-bold shadow-md transition cursor-pointer">
                                <i data-lucide="sparkles" class="w-4 h-4"></i>
                                <span>Mulai Konsultasi Baru</span>
                            </button>
                        </form>

                        <a href="{{ route('recommendations.general') }}"
                           class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-white border border-[#C5E3FA] text-[#255075] hover:border-signature-pink hover:text-signature-pink text-sm font-bold transition">
                            <i data-lucide="award" class="w-4 h-4"></i>
                            <span>Lihat Rekomendasi Umum</span>
                        </a>
                    </div>

                    @if ($activeSession)
                        <div class="pt-2">
                            <div class="cloudie-frame rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="flex items-start gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-[#E3F2FD] text-[#255075] flex items-center justify-center shrink-0 mt-0.5">
                                        <i data-lucide="history" class="w-4 h-4"></i>
                                    </div>
                                    <div>
                                        <p class="text-xs font-bold text-deep-plum">Kamu punya sesi konsultasi sebelumnya di peramban ini</p>
                                        <p class="text-xs text-berry-text mt-0.5">
                                            Status:
                                            @if ($activeSession->status === 'completed')
                                                <span class="font-semibold text-emerald-700">Selesai dihitung</span>
                                            @elseif ($activeSession->status === 'needs_revision')
                                                <span class="font-semibold text-amber-700">Perlu peninjauan jawaban perbandingan</span>
                                            @else
                                                <span class="font-semibold text-[#255075]">Tahap {{ $activeSession->current_step }} dari 3</span>
                                            @endif
                                        </p>
                                    </div>
                                </div>
                                @php
                                    $resumeRoute = match ($activeSession->status) {
                                        'completed' => route('wizard.results', $activeSession->session_token),
                                        'needs_revision' => route('wizard.ahp', $activeSession->session_token),
                                        default => $activeSession->current_step >= 2
                                            ? route('wizard.ahp', $activeSession->session_token)
                                            : route('wizard.needs', $activeSession->session_token),
                                    };
                                @endphp
                                <a href="{{ $resumeRoute }}"
                                   class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-full bg-[#E3F2FD] text-[#255075] hover:bg-[#C5E3FA] text-xs font-bold transition shrink-0">
                                    <span>Lanjutkan Sesi</span>
                                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                </a>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- 3-Step Visual Card --}}
                <div class="lg:col-span-5">
                    <div class="cloudie-frame-pink rounded-[28px] p-6 sm:p-7 space-y-5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-signature-pink">Alur Konsultasi</span>
                            <span class="px-3 py-1 rounded-full bg-[#E3F2FD] text-[#255075] text-[11px] font-bold">± 2–3 Menit</span>
                        </div>

                        <ol class="space-y-4">
                            <li class="flex items-start gap-3.5">
                                <span class="w-8 h-8 rounded-full bg-[#FCE8F2] border border-[#F3C8DF] text-signature-pink font-bold text-xs flex items-center justify-center shrink-0">1</span>
                                <div>
                                    <h2 class="font-sans text-sm font-bold text-deep-plum">Kenali Kebutuhan &amp; Filter Awal</h2>
                                    <p class="text-xs text-berry-text leading-relaxed mt-0.5">
                                        Pilih kondisi kulitmu, filter merek favorit bila ada, serta tentukan apakah ingin merangking seluruh produk atau khusus merek pilihanmu saja.
                                    </p>
                                </div>
                            </li>
                            <li class="flex items-start gap-3.5">
                                <span class="w-8 h-8 rounded-full bg-[#E3F2FD] border border-[#BBDDF8] text-[#255075] font-bold text-xs flex items-center justify-center shrink-0">2</span>
                                <div>
                                    <h2 class="font-sans text-sm font-bold text-deep-plum">{{ intdiv($criteria->count() * ($criteria->count() - 1), 2) }} Pertanyaan Prioritas (AHP)</h2>
                                    <p class="text-xs text-berry-text leading-relaxed mt-0.5">
                                        Bandingkan dua kriteria secara berdampingan memakai skala sederhana 1–9. Sistem otomatis mengecek konsistensi jawabanmu ($CR \le 0{,}10$).
                                    </p>
                                </div>
                            </li>
                            <li class="flex items-start gap-3.5">
                                <span class="w-8 h-8 rounded-full bg-[#EFEAFB] border border-[#D8CEEE] text-deep-plum font-bold text-xs flex items-center justify-center shrink-0">3</span>
                                <div>
                                    <h2 class="font-sans text-sm font-bold text-deep-plum">Rekomendasi Personal &amp; Perbandingan</h2>
                                    <p class="text-xs text-berry-text leading-relaxed mt-0.5">
                                        Dapatkan peringkat produk versi prioritasmu dengan metode SAW, lengkap dengan rincian skor serta perbandingannya terhadap rekomendasi umum.
                                    </p>
                                </div>
                            </li>
                        </ol>

                        <div class="p-3.5 rounded-2xl bg-[#F4F9FE] border border-[#C5E3FA] text-xs text-[#255075] leading-relaxed">
                            <strong>Ruang Lingkup Kajian:</strong> Dataset Cloudie Glow difokuskan khusus untuk pemilihan <em>facial wash</em> kulit berminyak ({{ $productsCount }} produk dari {{ $brandsCount }} merek) dan bukan alat diagnosis medis.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 5 Criteria Preview --}}
    <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-[#255075]">{{ $criteria->count() }} Kriteria Penilaian</span>
                <h2 class="font-editorial text-2xl sm:text-3xl font-bold text-deep-plum mt-1">
                    Apa Saja yang Akan Kamu Bandingkan?
                </h2>
            </div>
            <p class="text-xs text-berry-text max-w-md">
                Bobot pribadimu tidak akan digabung atau mengubah data narasumber resmi, sehingga kamu bebas bereksperimen sesuai kebutuhanmu.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
            @foreach ($criteria as $criterion)
                <div class="cloudie-frame rounded-2xl p-4 flex flex-col justify-between gap-3">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#FCE8F2] text-signature-pink">
                                {{ $criterion->code }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $criterion->attribute === 'cost' ? 'bg-[#E3F2FD] text-[#255075]' : 'bg-pink-mist text-berry-text' }}">
                                {{ ucfirst($criterion->attribute) }}
                            </span>
                        </div>
                        <h3 class="font-sans text-sm font-bold text-deep-plum leading-snug">
                            {{ $criterion->name }}
                        </h3>
                        <p class="text-xs text-berry-text leading-relaxed">
                            {{ $criterion->description }}
                        </p>
                    </div>
                    <div class="pt-2 border-t border-soft-border text-[11px] text-berry-text font-medium">
                        Rentang skor rubrik: <strong>{{ $criterion->scale_min }}–{{ $criterion->scale_max }}</strong>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endsection
