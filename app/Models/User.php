<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, HasUuids, Notifiable;

    protected $fillable = [
        'full_name',
        'nick_name',
        'display_name',
        'email',
        'password',
        'avatar_path',
        'gender',
        'birthday',
        'theme',
        'onboarding_completed',
        'card_variant',
        'card_color',
        'data_consent',
        'marketing_consent',
        'active_organization_id',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'birthday' => 'date',
            'onboarding_completed' => 'boolean',
            'data_consent' => 'boolean',
            'marketing_consent' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    // Relationships
    public function contactLinks(): MorphMany
    {
        return $this->morphMany(ContactLink::class, 'linkable');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)
            ->using(RoleUser::class)
            ->withPivot('verified', 'verified_at', 'last_accessed_at')
            ->withTimestamps();
    }

    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class)
            ->using(OrganizationUser::class)
            ->withPivot('role', 'joined_at', 'last_accessed_at')
            ->withTimestamps();
    }

    public function ownedOrganizations(): BelongsToMany
    {
        return $this->organizations()->wherePivot('role', 'owner');
    }

    public function activeOrganization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'active_organization_id');
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class)
            ->withPivot('role', 'joined_at')
            ->withTimestamps();
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function connections(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_connections', 'user_id', 'connected_user_id')
            ->withPivot('connected_at')
            ->withTimestamps();
    }

    public function channels(): BelongsToMany
    {
        return $this->belongsToMany(Channel::class, 'user_channels')
            ->using(UserChannel::class)
            ->withPivot('channel_key')
            ->withTimestamps();
    }

    public function employmentHistory(): HasMany
    {
        return $this->hasMany(UserDetail::class)->orderByDesc('started_date');
    }

    public function currentPosition(): HasOne
    {
        return $this->hasOne(UserDetail::class)->where('is_active', true)->orderByDesc('started_date');
    }

    public function eventMembers(): HasMany
    {
        return $this->hasMany(EventMember::class);
    }

    public function createdEvents(): HasMany
    {
        return $this->hasMany(Event::class, 'created_by');
    }

    public function createdTasks(): HasMany
    {
        return $this->hasMany(EventTask::class, 'owner_id');
    }

    public function taskAssignments(): HasMany
    {
        return $this->hasMany(EventTaskAssignment::class);
    }

    // Helper methods
    public function hasRole(string $roleName): bool
    {
        // Check loaded relationship first to avoid extra queries
        if ($this->relationLoaded('roles')) {
            return $this->roles->contains('name', $roleName);
        }

        return $this->roles()->where('name', $roleName)->exists();
    }

    public function hasAnyRole(array $roleNames): bool
    {
        // Check loaded relationship first to avoid extra queries
        if ($this->relationLoaded('roles')) {
            return $this->roles->whereIn('name', $roleNames)->isNotEmpty();
        }

        return $this->roles()->whereIn('name', $roleNames)->exists();
    }

    public function requiresVerification(): bool
    {
        // Check loaded relationship first to avoid extra queries
        if ($this->relationLoaded('roles')) {
            return $this->roles->contains('requires_verification', true);
        }

        return $this->roles()->where('requires_verification', true)->exists();
    }

    public function updateLastAccessedRole(string $roleName): void
    {
        $role = Role::where('name', $roleName)->first();

        if ($role && $this->hasRole($roleName)) {
            $this->roles()->updateExistingPivot($role->id, [
                'last_accessed_at' => now(),
            ]);
        }
    }

    public function hasChannel(string $code): bool
    {
        return $this->channels()->where('code', $code)->exists();
    }

    public function getChannelKey(string $code): ?string
    {
        $channel = $this->channels()->where('code', $code)->first();

        return $channel?->pivot->channel_key;
    }

    public function linkChannel(Channel $channel, string $channelKey): UserChannel
    {
        return UserChannel::create([
            'user_id' => $this->id,
            'channel_id' => $channel->id,
            'channel_key' => $channelKey,
        ]);
    }

    protected ?int $cachedEventsCount = null;

    protected ?int $cachedConnectionsCount = null;

    protected function eventsCount(): Attribute
    {
        return Attribute::make(
            get: function () {
                // Return cached value if available
                if ($this->cachedEventsCount !== null) {
                    return $this->cachedEventsCount;
                }

                // Use subquery to avoid N+1: single query instead of pluck + whereIn
                $orgEventsCount = Event::query()
                    ->whereIn('organization_id', $this->organizations()->select('organizations.id'))
                    ->count();

                // ARCHIVED: attendedEventsCount via orders relationship (moved to archive/stripe-payments)
                $attendedEventsCount = 0;

                // Cache result on model instance for this request
                $this->cachedEventsCount = $orgEventsCount + $attendedEventsCount;

                return $this->cachedEventsCount;
            }
        );
    }

    protected function connectionsCount(): Attribute
    {
        return Attribute::make(
            get: function () {
                // Use loadCount result if available (from loadCount('connections'))
                if ($this->cachedConnectionsCount !== null) {
                    return $this->cachedConnectionsCount;
                }

                // Cache result on model instance for this request
                $this->cachedConnectionsCount = $this->connections()->count();

                return $this->cachedConnectionsCount;
            }
        );
    }

    protected function avatarPath(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->attributes['avatar_path'] ?? null
        );
    }

    protected function jobTitle(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->currentPosition?->job_title
        );
    }

    protected function organization(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->currentPosition?->organization
        );
    }

    protected function basedLocation(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->currentPosition?->based_location
        );
    }

    protected function profilePhotoUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->avatar_path
                ? asset('storage/'.$this->avatar_path)
                : "https://ui-avatars.com/api/?name=".urlencode($this->full_name ?? $this->display_name)."&background=random"
        );
    }
}
