<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PairwiseComparison extends Model
{
    use HasFactory;

    protected $fillable = [
        'ahp_session_id',
        'criterion_row_id',
        'criterion_col_id',
        'value',
        'selected_side',
        'saaty_scale',
        'is_input_pair',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'float',
            'saaty_scale' => 'integer',
            'is_input_pair' => 'boolean',
        ];
    }

    public function ahpSession(): BelongsTo
    {
        return $this->belongsTo(AhpSession::class);
    }

    public function rowCriterion(): BelongsTo
    {
        return $this->belongsTo(Criterion::class, 'criterion_row_id');
    }

    public function colCriterion(): BelongsTo
    {
        return $this->belongsTo(Criterion::class, 'criterion_col_id');
    }
}
