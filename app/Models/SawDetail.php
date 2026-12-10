<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SawDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'saw_session_id',
        'product_id',
        'product_code_snapshot',
        'product_name_snapshot',
        'criterion_id',
        'raw_score',
        'divider_value',
        'normalized_value',
        'weight_used',
        'contribution_value',
    ];

    protected function casts(): array
    {
        return [
            'raw_score' => 'float',
            'divider_value' => 'float',
            'normalized_value' => 'float',
            'weight_used' => 'float',
            'contribution_value' => 'float',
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

    public function criterion(): BelongsTo
    {
        return $this->belongsTo(Criterion::class);
    }
}
