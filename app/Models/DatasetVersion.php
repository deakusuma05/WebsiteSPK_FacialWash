<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DatasetVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'version_code',
        'name',
        'description',
        'source_reference',
        'status',
        'is_current',
        'parent_version_id',
        'created_by',
        'locked_at',
    ];

    protected function casts(): array
    {
        return [
            'is_current' => 'boolean',
            'locked_at' => 'datetime',
        ];
    }

    public function parentVersion(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_version_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(ProductEvaluation::class);
    }

    public function sawSessions(): HasMany
    {
        return $this->hasMany(SawSession::class);
    }

    public function consumerSessions(): HasMany
    {
        return $this->hasMany(ConsumerSession::class);
    }

    public static function current(): ?self
    {
        return static::where('is_current', true)->latest('id')->first();
    }
}
