<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AhpSessionMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_ahp_session_id',
        'member_ahp_session_id',
        'member_weight',
    ];

    protected function casts(): array
    {
        return [
            'member_weight' => 'float',
        ];
    }

    public function parentSession(): BelongsTo
    {
        return $this->belongsTo(AhpSession::class, 'parent_ahp_session_id');
    }

    public function memberSession(): BelongsTo
    {
        return $this->belongsTo(AhpSession::class, 'member_ahp_session_id');
    }
}
