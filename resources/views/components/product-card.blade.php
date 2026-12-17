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
        1 => 'Di bawah Rp25.000 / 100 ml',
        2 => 'Rp25.000 – Rp49.999 / 100 ml',
        3 => 'Rp50.000 – Rp74.999 / 100 ml',
        4 => 'Rp75.000 – Rp99.999 / 100 ml',
        5 => 'Rp100.000 ke atas / 100 ml',
        default => null,
    };

    $fallbackIllustration = match (true) {
        $c5Score >= 4 => asset('images/textures/gel-cleanser.jpg'),
        $c5Score === 3 => asset('images/textures/foam-cleanser.jpg'),
        default => asset('images/textures/cream-cleanser.jpg'),
    };
    $resolvedImageUrl = $product->resolvedImageUrl();
@endphp

<article class="group cloudie-card-interactive rounded-[22px] flex flex-col overflow-hidden">
    {{-- Consistent Square Photo Stage --}}
    <div class="p-3 pb-0">
        <div class="relative aspect-square bg-white rounded-[16px] border border-[#DCEAF8] p-4 flex items-center justify-center overflow-hidden shadow-inner">
            <span class="absolute top-2.5 left-2.5 z-10 px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#E3F2FD] text-[#244E73] border border-[#BBDDF8]">
                {{ $product->code }}
            </span>

            @if ($rankResult)
                <span class="absolute top-2.5 right-2.5 z-10 inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-signature-pink text-white shadow-sm">
                    <i data-lucide="crown" class="w-3 h-3"></i>
                    <span>#{{ $rankResult->rank_position }} • {{ number_format((float) $rankResult->preference_score, 4, ',', '.') }}</span>
                </span>
            @endif

            @if ($resolvedImageUrl)
                <img src="{{ $resolvedImageUrl }}"
                     alt="{{ $product->name }}"
                     class="w-full h-full object-contain transition-transform duration-300 group-hover:scale-105"
                     loading="lazy">
            @else
                <img src="{{ $fallbackIllustration }}"
                     alt="Ilustrasi tekstur {{ $product->name }}"
                     class="w-full h-full object-contain transition-transform duration-300 group-hover:scale-105"
                     loading="lazy">
                <span class="absolute bottom-2 inset-x-2 text-center py-1 px-2 rounded-full bg-white/92 backdrop-blur-xs border border-[#E5D4E3] text-[10px] font-medium text-berry-text shadow-xs">
                    Ilustrasi tekstur produk
                </span>
            @endif
        </div>
    </div>

    {{-- Card Body --}}
    <div class="p-5 pt-4 flex-1 flex flex-col justify-between gap-4 bg-white">
        <div class="space-y-2">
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

            <h3 class="font-sans text-[15px] font-bold text-deep-plum leading-snug line-clamp-2 min-h-[2.6rem]">
                <a href="{{ route('products.show', $product->slug) }}" class="hover:text-signature-pink transition">
                    {{ $product->name }}
                </a>
            </h3>

            <div class="pt-1">
                @if ($product->hasVerifiedPricePer100Ml())
                    <p class="text-sm font-bold text-deep-plum">
                        Rp{{ number_format((float) $product->price_per_100ml_idr, 0, ',', '.') }}
                        <span class="text-xs font-normal text-berry-text">/ 100 ml</span>
                    </p>
                @elseif ($priceRangeText)
                    <div class="p-2.5 rounded-xl bg-[#FDF4F9] border border-[#F3DCE9]">
                        <p class="text-[11px] text-berry-text">Kisaran harga</p>
                        <p class="text-xs text-[#255075] font-bold mt-0.5">{{ $priceRangeText }}</p>
                    </div>
                @endif
            </div>
        </div>

        <div class="pt-3 border-t border-soft-border/80 flex items-center justify-between gap-2">
            <a href="{{ route('products.compare', ['codes' => [$product->code, 'A27']]) }}"
               class="text-[11px] font-semibold text-[#255075] hover:text-signature-pink transition">
                + Bandingkan
            </a>
            <a href="{{ route('products.show', $product->slug) }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-gradient-to-r from-[#FCE6F1] to-[#E3F2FD] text-deep-plum border border-[#DFCDE4] hover:from-signature-pink hover:to-signature-pink hover:text-white hover:border-signature-pink transition shrink-0">
                <span>Detail Produk</span>
                <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
            </a>
        </div>
    </div>
</article>
