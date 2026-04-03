<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventDriveContent extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'event_drive_id',
        'created_by',
        'updated_by',
        'parent_id',
        'file_name',
        'file_size',
        'file_type',
        'url',
        'content_type',
        'external_id',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'float',
            'metadata' => 'array',
        ];
    }

    public function eventDrive(): BelongsTo
    {
        return $this->belongsTo(EventDrive::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(EventDriveContent::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(EventDriveContent::class, 'parent_id');
    }
}
