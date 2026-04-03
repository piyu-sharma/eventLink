<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventCommunityFunction extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'event_community_id',
        'community_function_id',
        'created_by',
        'updated_by',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function eventCommunity(): BelongsTo
    {
        return $this->belongsTo(EventCommunity::class);
    }

    public function communityFunction(): BelongsTo
    {
        return $this->belongsTo(CommunityFunction::class);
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
