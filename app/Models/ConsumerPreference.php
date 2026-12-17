<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsumerPreference extends Model
{
    use HasFactory;

    protected $fillable = [
        'consumer_session_id',
        'skin_type',
        'filter_by_skin',
        'budget_max_per_100ml',
        'preferred_brand_ids',
        'no_brand_preference',
        'ranking_mode',
    ];

    protected function casts(): array
    {
        return [
            'budget_max_per_100ml' => 'integer',
            'preferred_brand_ids' => 'array',
            'no_brand_preference' => 'boolean',
            'filter_by_skin' => 'boolean',
        ];
    }

    public function consumerSession(): BelongsTo
    {
        return $this->belongsTo(ConsumerSession::class);
    }
}
