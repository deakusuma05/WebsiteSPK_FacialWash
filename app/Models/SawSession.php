<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SawSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'session_code',
        'name',
        'session_type',
        'dataset_version_id',
        'ahp_session_id',
        'consumer_session_id',
        'ranking_mode',
        'evaluated_product_count',
        'active_filters',
        'dividers',
        'calculation_snapshot',
        'is_simulation',
        'is_published',
        'approval_status',
        'needs_recalculation',
        'approved_by',
        'approved_at',
        'created_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'evaluated_product_count' => 'integer',
            'active_filters' => 'array',
            'dividers' => 'array',
            'calculation_snapshot' => 'array',
            'is_simulation' => 'boolean',
            'is_published' => 'boolean',
            'needs_recalculation' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    public function datasetVersion(): BelongsTo
    {
        return $this->belongsTo(DatasetVersion::class);
    }

    public function ahpSession(): BelongsTo
    {
        return $this->belongsTo(AhpSession::class);
    }

    public function consumerSession(): BelongsTo
    {
        return $this->belongsTo(ConsumerSession::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function details(): HasMany
    {
        return $this->hasMany(SawDetail::class);
    }

    public function rankingResults(): HasMany
    {
        return $this->hasMany(RankingResult::class)->orderBy('rank_position');
    }
}
