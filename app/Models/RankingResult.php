<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RankingResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'saw_session_id',
        'product_id',
        'product_code_snapshot',
        'product_name_snapshot',
        'brand_name_snapshot',
        'preference_score',
        'rank_position',
        'is_tied',
        'passes_display_filter',
        'dominant_criterion_id',
        'explanation_summary',
    ];

    protected function casts(): array
    {
        return [
            'preference_score' => 'float',
            'rank_position' => 'integer',
            'is_tied' => 'boolean',
            'passes_display_filter' => 'boolean',
        ];
    }

    public function sawSession(): BelongsTo
    {
        return $this->belongsTo(SawSession::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function dominantCriterion(): BelongsTo
    {
        return $this->belongsTo(Criterion::class, 'dominant_criterion_id');
    }
}
