<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AhpSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'session_code',
        'name',
        'session_type',
        'respondent_id',
        'consumer_session_id',
        'created_by',
        'criteria_count',
        'lambda_max',
        'ci',
        'ri',
        'cr',
        'is_consistent',
        'is_simulation',
        'confirmation_status',
        'approval_status',
        'is_published',
        'needs_recalculation',
        'approved_by',
        'approved_at',
        'calculation_snapshot',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'criteria_count' => 'integer',
            'lambda_max' => 'float',
            'ci' => 'float',
            'ri' => 'float',
            'cr' => 'float',
            'is_consistent' => 'boolean',
            'is_simulation' => 'boolean',
            'is_published' => 'boolean',
            'needs_recalculation' => 'boolean',
            'approved_at' => 'datetime',
            'calculation_snapshot' => 'array',
        ];
    }

    public function respondent(): BelongsTo
    {
        return $this->belongsTo(Respondent::class);
    }

    public function consumerSession(): BelongsTo
    {
        return $this->belongsTo(ConsumerSession::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function pairwiseComparisons(): HasMany
    {
        return $this->hasMany(PairwiseComparison::class);
    }

    public function criterionWeights(): HasMany
    {
        return $this->hasMany(CriterionWeight::class);
    }

    public function memberLinks(): HasMany
    {
        return $this->hasMany(AhpSessionMember::class, 'parent_ahp_session_id');
    }

    public function parentLinks(): HasMany
    {
        return $this->hasMany(AhpSessionMember::class, 'member_ahp_session_id');
    }

    public function sawSessions(): HasMany
    {
        return $this->hasMany(SawSession::class);
    }
}
