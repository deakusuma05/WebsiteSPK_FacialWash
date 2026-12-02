@props([
    'product',
    'rankResult' => null,
])

@php
    $c2Eval = $product->evaluations->first(fn ($ev) => $ev->criterion?->code === 'C2');
    $c5Eval = $product->evaluations->first(fn ($ev) => $ev->criterion?->code === 'C5');
    $c2Score = $c2Eval?->score;
    $c5Score = $c5Eval?->score ?? 4;

    $priceRangeText = match ($c2Score) {
        1 => '< Rp25.000 / 100 ml (Skor C2: 1)',
        2 => 'Rp25.000 – Rp49.999 / 100 ml (Skor C2: 2)',
        3 => 'Rp50.000 – Rp74.999 / 100 ml (Skor C2: 3)',
        4 => 'Rp75.000 – Rp99.999 / 100 ml (Skor C2: 4)',
        5 => '≥ Rp100.000 / 100 ml (Skor C2: 5)',
        default => null,
    };

    $fallbackIllustration = match (true) {
        $c5Score >= 4 => asset('images/textures/gel-cleanser.jpg'),
        $c5Score === 3 => asset('images/textures/foam-cleanser.jpg'),
        default => asset('images/textures/cream-cleanser.jpg'),
    };
@endphp

<article class="group cloudie-card-interactive rounded-[22px] flex flex-col overflow-hidden">
    {{-- Consistent Square Photo Stage with Soft Blue/Pink Inner Frame --}}
    <div class="p-3 pb-0">
        <div class="relative aspect-square bg-white rounded-[16px] border border-[#DCEAF8] p-4 flex items-center justify-center overflow-hidden shadow-inner">
            {{-- Code Pill (Soft Sky Blue + Plum) --}}
            <span class="absolute top-2.5 left-2.5 z-10 px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#E3F2FD] text-[#244E73] border border-[#BBDDF8]">
                {{ $product->code }}
            </span>

            {{-- Ranking & SAW Score Badge ONLY if a real calculation result exists --}}
            @if ($rankResult)
                <span class="absolute top-2.5 right-2.5 z-10 inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-signature-pink text-white shadow-sm">
                    <i data-lucide="crown" class="w-3 h-3"></i>
                    <span>#{{ $rankResult->rank_position }} • {{ number_format($rankResult->preference_score, 4, ',', '.') }}</span>
                </span>
            @endif

            @if ($product->image_url)
                <img src="{{ $product->image_url }}"
                     alt="{{ $product->name }}"
                     class="w-full h-full object-contain transition-transform duration-300 group-hover:scale-105"
                     loading="lazy">
            @else
                <img src="{{ $fallbackIllustration }}"
                     alt="Ilustrasi tekstur {{ $product->texture_label ?? 'facial wash' }} untuk {{ $product->name }}"
                     class="w-full h-full object-contain transition-transform duration-300 group-hover:scale-105"
                     loading="lazy">
                <span class="absolute bottom-2 inset-x-2 text-center py-1 px-2 rounded-full bg-white/92 backdrop-blur-xs border border-[#E5D4E3] text-[10px] font-medium text-berry-text shadow-xs">
                    Ilustrasi tekstur • Foto kemasan resmi belum diunggah
                </span>
            @endif
        </div>
    </div>

    {{-- Card Body --}}
    <div class="p-5 pt-4 flex-1 flex flex-col justify-between gap-4 bg-white">
        <div class="space-y-2">
            {{-- Brand Label + Soft Blue Skin Type Pill --}}
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-signature-pink">
                    {{ $product->brand?->name ?? 'Brand' }}
                </span>
                @if ($product->skin_type_claim)
                    <span class="text-[10px] px-2.5 py-0.5 rounded-full bg-[#E3F2FD] text-[#234B6E] border border-[#C5E3FA] font-semibold truncate max-w-[148px]">
                        {{ $product->skin_type_claim }}
                    </span>
                @endif
            </div>

            {{-- Full Product Name (exact from Excel) --}}
            <h3 class="font-sans text-[15px] font-bold text-deep-plum leading-snug line-clamp-2 min-h-[2.6rem]">
                <a href="{{ route('products.show', $product->slug) }}" class="hover:text-signature-pink transition">
                    {{ $product->name }}
                </a>
            </h3>

            {{-- Honest Price State --}}
            <div class="pt-1">
                @if ($product->hasVerifiedPricePer100Ml())
                    <p class="text-sm font-bold text-deep-plum">
                        Rp{{ number_format((float) $product->price_per_100ml_idr, 0, ',', '.') }}
                        <span class="text-xs font-normal text-berry-text">/ 100 ml</span>
                    </p>
                @else
                    <div class="p-2.5 rounded-xl bg-[#FDF4F9] border border-[#F3DCE9]">
                        <p class="text-[11px] font-semibold text-berry-text">
                            Harga Rp aktual: <span class="italic font-normal">Belum terverifikasi</span>
                        </p>
                        @if ($priceRangeText)
                            <p class="text-[11px] text-[#255075] font-medium mt-0.5">
                                {{ $priceRangeText }}
                            </p>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        {{-- Action Button --}}
        <div class="pt-3 border-t border-soft-border/80 flex items-center justify-between gap-2">
            <span class="text-[11px] text-berry-text font-medium truncate">
                {{ $product->texture_label ?? 'Tekstur terdata di C5' }}
            </span>
            <a href="{{ route('products.show', $product->slug) }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-gradient-to-r from-[#FCE6F1] to-[#E3F2FD] text-deep-plum border border-[#DFCDE4] hover:from-signature-pink hover:to-signature-pink hover:text-white hover:border-signature-pink transition shrink-0">
                <span>Detail</span>
                <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
            </a>
        </div>
    </div>
</article>
