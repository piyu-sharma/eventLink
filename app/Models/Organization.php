<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Organization extends Model
{
    /** @use HasFactory<\Database\Factories\OrganizationFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'owner_id',
        'organization_type_id',
        'name',
        'slug',
        'description',
        'logo_url',
        'address',
        'remark',
        'is_active',
        'current_approver_id',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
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
    public function organizationType(): BelongsTo
    {
        return $this->belongsTo(OrganizationType::class);
    }

    public function ownerUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function currentApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_approver_id');
    }

    public function executors(): HasMany
    {
        return $this->hasMany(OrganizationExecutor::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->using(OrganizationUser::class)
            ->withPivot('role', 'title', 'joined_at', 'last_accessed_at')
            ->withTimestamps();
    }

    public function owner(): BelongsToMany
    {
        return $this->users()->wherePivot('role', 'owner');
    }

    public function admins(): BelongsToMany
    {
        return $this->users()->wherePivot('role', 'admin');
    }

    public function members(): BelongsToMany
    {
        return $this->users()->wherePivot('role', 'member');
    }

    public function coOwner(): BelongsToMany
    {
        return $this->users()->wherePivot('role', 'co_owner');
    }

    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(OrganizationLog::class);
    }

    public function contactLinks(): MorphMany
    {
        return $this->morphMany(ContactLink::class, 'linkable');
    }

    public function collaborations(): HasMany
    {
        return $this->hasMany(OrganizationCollaboration::class, 'organization_id');
    }

    public function collaboratingOrganizations(): BelongsToMany
    {
        return $this->belongsToMany(
            Organization::class,
            'organization_collaborations',
            'organization_id',
            'collaborator_organization_id'
        )
            ->withPivot('status', 'invited_by', 'accepted_at', 'rejected_at')
            ->withTimestamps();
    }
}
