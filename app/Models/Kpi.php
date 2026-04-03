<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kpi extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'name',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function kpiUnits(): HasMany
    {
        return $this->hasMany(KpiUnit::class);
    }

    public function eventMeasures(): HasMany
    {
        return $this->hasMany(EventMeasure::class);
    }
}
