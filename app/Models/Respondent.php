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
        // The academic dataset is considered confirmed when an administrator
        // explicitly sets the status and the confirmation timestamp exists.
        // Evidence notes remain optional metadata and are not used as a gate
        // for publishing the already-approved academic simulation.
        return $this->confirmation_status === 'confirmed'
            && $this->confirmed_at !== null;
    }

    public static function hasConfirmedRevision(): bool
    {
        return self::where('code', 'N2')->where('is_active', true)->first()?->isConfirmed() ?? false;
    }
}
