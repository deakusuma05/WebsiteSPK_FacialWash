<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CriterionWeight extends Model
{
    use HasFactory;

    protected $fillable = [
        'ahp_session_id',
        'criterion_id',
        'weight',
        'weighted_sum',
        'consistency_vector',
        'rank_order',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'float',
            'weighted_sum' => 'float',
            'consistency_vector' => 'float',
            'rank_order' => 'integer',
        ];
    }

    public function ahpSession(): BelongsTo
    {
        return $this->belongsTo(AhpSession::class);
    }

    public function criterion(): BelongsTo
    {
        return $this->belongsTo(Criterion::class);
    }
}
