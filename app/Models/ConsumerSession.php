<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class ConsumerSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'session_token',
        'dataset_version_id',
        'status',
        'current_step',
        'questionnaire_answers',
        'completed_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'current_step' => 'integer',
            'questionnaire_answers' => 'array',
            'completed_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public static function generateToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    public function datasetVersion(): BelongsTo
    {
        return $this->belongsTo(DatasetVersion::class);
    }

    public function preference(): HasOne
    {
        return $this->hasOne(ConsumerPreference::class);
    }

    public function ahpSession(): HasOne
    {
        return $this->hasOne(AhpSession::class);
    }

    public function sawSession(): HasOne
    {
        return $this->hasOne(SawSession::class);
    }
}
