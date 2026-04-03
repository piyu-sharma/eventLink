<?php

namespace App\Models;

use App\Services\OrganizationPermissionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationInvitation extends Model
{
    use HasUuids;

    protected $fillable = [
        'organization_id',
        'invited_by',
        'email',
        'role',
        'permissions',
        'team_id',
        'token',
        'expires_at',
        'accepted_at',
    ];

    protected function casts(): array
    {
        return [
            'permissions' => 'array',
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    /**
     * Get the organization that owns the invitation.
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * Get the user who sent the invitation.
     */
    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    /**
     * Get the team associated with the invitation.
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Scope a query to only include pending invitations.
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->whereNull('accepted_at')
            ->where('expires_at', '>', now());
    }

    /**
     * Scope a query to only include expired invitations.
     */
    public function scopeExpired(Builder $query): Builder
    {
        return $query->where('expires_at', '<=', now());
    }

    /**
     * Check if the invitation has expired.
     */
    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /**
     * Check if the invitation is still pending.
     */
    public function isPending(): bool
    {
        return is_null($this->accepted_at) && ! $this->isExpired();
    }

    /**
     * Accept the invitation for the given user.
     */
    public function accept(User $user): void
    {
        $this->update(['accepted_at' => now()]);

        // Add to organization (or update if already exists)
        $this->organization->users()->syncWithoutDetaching([
            $user->id => [
                'role' => $this->role,
                'joined_at' => now(),
            ],
        ]);

        // Grant permissions if this is an admin invitation with permissions
        if ($this->role === 'admin' && ! empty($this->permissions)) {
            $invitedByUser = $this->invitedBy;
            if ($invitedByUser) {
                OrganizationPermissionService::grantPermissions(
                    $user,
                    $this->organization,
                    $this->permissions,
                    $invitedByUser
                );
            }
        }

        // Also add user to core team if they're not already a member
        $coreTeam = $this->organization->teams()->where('is_core_team', true)->first();
        if ($coreTeam && ! $coreTeam->members()->where('users.id', $user->id)->exists()) {
            $coreTeam->members()->attach($user->id, ['joined_at' => now()]);
        }

        // Add to specified team if provided (and not the core team)
        if ($this->team_id && $this->team_id !== $coreTeam?->id) {
            $team = $this->team()->first();
            if ($team && ! $team->members()->where('users.id', $user->id)->exists()) {
                $team->members()->attach($user->id, ['joined_at' => now()]);
            }
        }
    }
}
