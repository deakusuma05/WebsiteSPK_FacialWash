<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Respondent extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'label',
        'profile_summary',
        'confirmation_status',
        'confirmed_at',
        'confirmation_evidence_note',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'confirmed_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function ahpSessions(): HasMany
    {
        return $this->hasMany(AhpSession::class);
    }

    public function isConfirmed(): bool
    {
        return $this->confirmation_status === 'confirmed';
    }
}
