<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventDrive extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'event_id',
        'event_key_id',
        'name',
        'bucket_name',
        'description',
        'drive_type',
        'external_id',
        'external_url',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function contents(): HasMany
    {
        return $this->hasMany(EventDriveContent::class);
    }
}
