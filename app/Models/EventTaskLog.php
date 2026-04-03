<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventTaskLog extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'event_task_id',
        'created_by',
        'updated_by',
        'action',
        'description',
        'old_values',
        'new_values',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function eventTask(): BelongsTo
    {
        return $this->belongsTo(EventTask::class);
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
