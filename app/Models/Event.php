<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    /** @use HasFactory<\Database\Factories\EventFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'organization_id',
        'stage_id',
        'created_by',
        'updated_by',
        'name',
        'slug',
        'description',
        'attendees',
        'exhibitors',
        'start_date',
        'end_date',
        'venue',
        'cover_image',
        'part_not_change',
        'status',
        'is_public',
        'language',
        'involvement_types',
        'venue_type',
        'capacity',
        'location_details',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'datetime',
            'end_date' => 'datetime',
            'attendees' => 'integer',
            'exhibitors' => 'integer',
            'is_public' => 'boolean',
            'involvement_types' => 'array',
            'capacity' => 'integer',
        ];
    }

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    // Relationships
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(EventAddress::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(EventActivity::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(EventAttachment::class, 'attachable_id')
            ->where('attachable_type', self::class);
    }

    public function communities(): HasMany
    {
        return $this->hasMany(EventCommunity::class);
    }

    public function drives(): HasMany
    {
        return $this->hasMany(EventDrive::class);
    }

    public function leaflets(): HasMany
    {
        return $this->hasMany(EventLeaflet::class);
    }

    public function measures(): HasMany
    {
        return $this->hasMany(EventMeasure::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(EventMember::class);
    }

    public function memberRoles(): HasMany
    {
        return $this->hasMany(EventMemberRole::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(EventTask::class);
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(EventTaskAnnouncement::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function promotions(): HasMany
    {
        return $this->hasMany(Promotion::class);
    }

    public function organizerQuestions(): HasMany
    {
        return $this->hasMany(OrganizerQuestion::class);
    }
}
