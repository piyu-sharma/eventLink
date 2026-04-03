<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventTaskAnnouncementComment extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'announcement_id',
        'created_by',
        'updated_by',
        'parent_id',
        'content',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function announcement(): BelongsTo
    {
        return $this->belongsTo(EventTaskAnnouncement::class);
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
        return $this->belongsTo(EventTaskAnnouncementComment::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(EventTaskAnnouncementComment::class, 'parent_id');
    }
}
