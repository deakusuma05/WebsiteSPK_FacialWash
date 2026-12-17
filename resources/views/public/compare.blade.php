@extends('layouts.app')

@section('title', 'Bandingkan Produk Facial Wash — Cloudie Glow')

@section('content')
    <section class="bg-cloudie-hero border-b-2 border-[#DECBE2] py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <span class="inline-block px-3 py-1 rounded-full bg-white border border-[#C5E3FA] text-xs font-bold uppercase tracking-wider text-[#255075]">
                Side-by-Side Comparison
            </span>
            <h1 class="font-editorial text-3xl sm:text-4xl font-bold text-deep-plum mt-2">
                Bandingkan Karakteristik &amp; Skor Produk
            </h1>
            <p class="text-sm text-berry-text mt-2 max-w-2xl">
                Pilih dua hingga empat produk facial wash untuk membandingkan sasaran jenis kulit, kisaran harga, tekstur, serta skor kriteria C1–C5 secara berdampingan.
            </p>
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 space-y-8">
        {{-- Product Picker Form --}}
        <form action="{{ route('products.compare') }}" method="GET" class="cloudie-frame rounded-[24px] p-6 space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                @for ($slot = 0; $slot < 4; $slot++)
                    <div>
                        <label class="block font-bold text-deep-plum mb-1">Produk {{ $slot + 1 }} {{ $slot < 2 ? '*' : '(Opsional)' }}</label>
                        <select name="codes[]" class="w-full px-3 py-2.5 rounded-xl bg-[#FFF7FB] border border-[#DECBE2]">
                            @if ($slot >= 2)
                                <option value="">— Tidak dipilih —</option>
                            @endif
                            @foreach ($allProducts as $p)
                                <option value="{{ $p->code }}" @selected(($requestedCodes[$slot] ?? '') === $p->code)>
                                    {{ $p->code }} — {{ $p->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endfor
            </div>
            <div class="flex justify-end gap-2">
                <a href="{{ route('products.compare') }}" class="px-4 py-2 rounded-full bg-pink-mist text-xs font-bold text-berry-text">Reset ke Top 3</a>
                <button type="submit" class="px-6 py-2 rounded-full bg-signature-pink text-white text-xs font-bold hover:bg-[#d9629b] transition">
                    Tampilkan Perbandingan
                </button>
            </div>
        </form>

        {{-- Comparison Matrix Table --}}
        @if ($comparedProducts->isNotEmpty())
            <div class="cloudie-frame rounded-[26px] p-6 overflow-x-auto">
                <table class="min-w-full text-xs sm:text-sm text-left">
                    <thead>
                        <tr class="border-b-2 border-[#DCE8F6]">
                            <th class="p-4 w-48 font-bold text-[#255075] bg-[#F4F9FE] rounded-tl-xl">Aspek Perbandingan</th>
                            @foreach ($comparedProducts as $prod)
                                @php $compareImg = $prod->resolvedImageUrl(); @endphp
                                <th class="p-4 min-w-[210px] align-top">
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#E3F2FD] text-[#255075]">{{ $prod->code }}</span>
                                    @if ($compareImg)
                                        <div class="mt-2.5 w-24 h-24 rounded-2xl bg-white border border-[#DCEAF8] p-2 flex items-center justify-center overflow-hidden">
                                            <img src="{{ $compareImg }}" alt="{{ $prod->name }}" class="w-full h-full object-contain" loading="lazy">
                                        </div>
                                    @endif
                                    <p class="text-xs font-bold uppercase text-signature-pink mt-2">{{ $prod->brand?->name }}</p>
                                    <a href="{{ route('products.show', $prod->slug) }}" class="font-editorial text-base font-bold text-deep-plum hover:text-signature-pink block mt-0.5">
                                        {{ $prod->name }}
                                    </a>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-soft-border">
                        @if (! empty($rankMap))
                            <tr class="bg-[#FFF7FB]">
                                <td class="p-4 font-bold text-deep-plum">Peringkat &amp; Skor Umum</td>
                                @foreach ($comparedProducts as $prod)
                                    @php $rInfo = $rankMap[$prod->code] ?? null; @endphp
                                    <td class="p-4">
                                        @if ($rInfo)
                                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-signature-pink text-white">
                                                #{{ $rInfo['rank_position'] }}{{ !empty($rInfo['is_tied']) ? ' (Seri)' : '' }}
                                            </span>
                                            <span class="block font-mono font-bold text-deep-plum mt-1.5">
                                                Skor: {{ number_format((float) $rInfo['preference_score'], 6, ',', '.') }}
                                            </span>
                                        @else
                                            <span class="text-berry-text">-</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endif

                        <tr>
                            <td class="p-4 font-bold text-deep-plum bg-[#F4F9FE]/60">Sasaran Jenis Kulit</td>
                            @foreach ($comparedProducts as $prod)
                                <td class="p-4">{{ $prod->skin_type_claim ?? '-' }}</td>
                            @endforeach
                        </tr>

                        <tr>
                            <td class="p-4 font-bold text-deep-plum bg-[#F4F9FE]/60">Tekstur Pembersih</td>
                            @foreach ($comparedProducts as $prod)
                                <td class="p-4">{{ $prod->texture_label ?? '-' }}</td>
                            @endforeach
                        </tr>

                        @foreach ($criteria as $c)
                            <tr>
                                <td class="p-4 font-bold text-deep-plum bg-[#F4F9FE]/60">
                                    {{ $c->code }} — {{ $c->name }}
                                    <span class="block text-[11px] font-normal text-berry-text">{{ ucfirst($c->attribute) }} (Skala {{ $c->scale_min }}–{{ $c->scale_max }})</span>
                                </td>
                                @foreach ($comparedProducts as $prod)
                                    @php
                                        $ev = $prod->evaluations->firstWhere('criterion_id', $c->id);
                                        $contrib = $contribMap[$prod->code][$c->code] ?? null;
                                    @endphp
                                    <td class="p-4">
                                        <span class="font-editorial text-xl font-bold text-deep-plum">{{ $ev?->score ?? '-' }}</span>
                                        @if ($contrib !== null)
                                            <span class="block text-[11px] font-mono text-[#255075] mt-0.5">
                                                Kontribusi SAW: {{ number_format((float) $contrib, 4, ',', '.') }}
                                            </span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
