<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductEvaluation extends Model
{
    use HasFactory;

    protected $fillable = [
        'dataset_version_id',
        'product_id',
        'criterion_id',
        'score',
        'verification_status',
        'audit_note',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        $markSawStale = function (self $evaluation): void {
            SawSession::where('dataset_version_id', $evaluation->dataset_version_id)
                ->update([
                    'needs_recalculation' => true,
                    'is_published' => false,
                ]);
        };

        static::saved($markSawStale);
        static::deleted($markSawStale);
    }

    public function datasetVersion(): BelongsTo
    {
        return $this->belongsTo(DatasetVersion::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function criterion(): BelongsTo
    {
        return $this->belongsTo(Criterion::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
