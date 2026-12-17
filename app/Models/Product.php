<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'numeric_order',
        'brand_id',
        'name',
        'slug',
        'image_url',
        'image_license_note',
        'actual_price_idr',
        'package_volume_value',
        'package_volume_unit',
        'price_per_100ml_idr',
        'skin_type_claim',
        'active_ingredients_verified',
        'texture_label',
        'verification_status',
        'audit_notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'numeric_order' => 'integer',
            'actual_price_idr' => 'integer',
            'package_volume_value' => 'decimal:2',
            'price_per_100ml_idr' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(ProductEvaluation::class);
    }

    public function dataSources(): HasMany
    {
        return $this->hasMany(DataSource::class);
    }

    public function sawDetails(): HasMany
    {
        return $this->hasMany(SawDetail::class);
    }

    public function rankingResults(): HasMany
    {
        return $this->hasMany(RankingResult::class);
    }

    protected static function booted(): void
    {
        $markSawStale = function (): void {
            SawSession::query()->update([
                'needs_recalculation' => true,
                'is_published' => false,
            ]);
        };

        static::saved($markSawStale);
        static::deleted($markSawStale);
    }

    public function hasVerifiedPricePer100Ml(): bool
    {
        return $this->price_per_100ml_idr !== null && (float) $this->price_per_100ml_idr > 0;
    }

    /**
     * Find a local product image inside public/images/products matching the product code.
     */
    public static function findLocalProductImagePath(string $code): ?string
    {
        $normalizedCode = strtoupper(trim($code));
        if ($normalizedCode === '') {
            return null;
        }

        $dir = public_path('images/products');
        if (! is_dir($dir)) {
            return null;
        }

        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            foreach ([$ext, strtoupper($ext)] as $candidateExt) {
                $relative = "images/products/{$normalizedCode}.{$candidateExt}";
                if (is_file(public_path($relative))) {
                    return $relative;
                }
            }
        }

        return null;
    }

    /**
     * Resolve displayable image URL from stored image_url or local public/images/products/{code}.
     */
    public function resolvedImageUrl(): ?string
    {
        $raw = trim((string) $this->image_url);
        if ($raw !== '') {
            if (preg_match('/^(https?:)?\/\//i', $raw) === 1) {
                return $raw;
            }

            $relative = ltrim($raw, '/');
            if (is_file(public_path($relative))) {
                return asset($relative);
            }
        }

        $localPath = self::findLocalProductImagePath((string) $this->code);

        return $localPath !== null ? asset($localPath) : null;
    }
}
