<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataSource extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'criterion_id',
        'source_type',
        'title',
        'url',
        'captured_at',
        'verification_status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'captured_at' => 'date',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function criterion(): BelongsTo
    {
        return $this->belongsTo(Criterion::class);
    }
}
