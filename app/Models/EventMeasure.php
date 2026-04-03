<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventMeasure extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'event_id',
        'kpi_id',
        'kpi_unit_id',
        'created_by',
        'updated_by',
        'sequence',
        'kpi_value',
        'target_value',
        'actual_value',
        'description',
        'measured_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'kpi_value' => 'decimal:2',
            'target_value' => 'decimal:2',
            'actual_value' => 'decimal:2',
            'measured_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function kpi(): BelongsTo
    {
        return $this->belongsTo(Kpi::class);
    }

    public function kpiUnit(): BelongsTo
    {
        return $this->belongsTo(KpiUnit::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
