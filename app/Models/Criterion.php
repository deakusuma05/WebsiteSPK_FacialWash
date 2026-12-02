<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Criterion extends Model
{
    use HasFactory;

    protected $table = 'criteria';

    protected $fillable = [
        'code',
        'name',
        'attribute',
        'scale_min',
        'scale_max',
        'rubric_status',
        'description',
        'display_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'scale_min' => 'integer',
            'scale_max' => 'integer',
            'display_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scales(): HasMany
    {
        return $this->hasMany(CriterionScale::class)->orderBy('score');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(ProductEvaluation::class);
    }

    public function weights(): HasMany
    {
        return $this->hasMany(CriterionWeight::class);
    }

    public function dataSources(): HasMany
    {
        return $this->hasMany(DataSource::class);
    }

    public function isBenefit(): bool
    {
        return $this->attribute === 'benefit';
    }

    public function isCost(): bool
    {
        return $this->attribute === 'cost';
    }
}
