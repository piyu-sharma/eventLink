<?php

namespace App\Services;

use App\Enums\OrganizationPermission;
use App\Models\Organization;
use App\Models\OrganizationUserPermission;
use App\Models\User;

class OrganizationPermissionService
{
    /**
     * Check if user has a specific permission in an organization.
     */
    public static function hasPermission(User $user, Organization $organization, OrganizationPermission $permission): bool
    {
        $role = self::getUserRole($user, $organization);

        if (! $role) {
            return false;
        }

        // Owner has ALL permissions
        if ($role === 'owner') {
            return true;
        }

        // Co-Owner has most permissions (except owner-only ones)
        if ($role === 'co_owner') {
            return self::coOwnerHasPermission($permission);
        }

        // Admin permissions are custom - check the database
        if ($role === 'admin') {
            return self::adminHasPermission($user, $organization, $permission);
        }

        // Members have no org-level permissions
        return false;
    }

    /**
     * Get user's role in organization.
     */
    public static function getUserRole(User $user, Organization $organization): ?string
    {
        return $organization->users()
            ->where('users.id', $user->id)
            ->first()?->pivot?->role;
    }

    /**
     * Check if user is at least a specific role level in the organization.
     * Role hierarchy: owner > co_owner > admin > member
     */
    public static function isAtLeastRole(User $user, Organization $organization, string $minimumRole): bool
    {
        $role = self::getUserRole($user, $organization);

        if (! $role) {
            return false;
        }

        $roleHierarchy = [
            'owner' => 4,
            'co_owner' => 3,
            'admin' => 2,
            'member' => 1,
        ];

        $userRoleLevel = $roleHierarchy[$role] ?? 0;
        $minimumRoleLevel = $roleHierarchy[$minimumRole] ?? 0;

        return $userRoleLevel >= $minimumRoleLevel;
    }

    /**
     * Check if co-owner has a permission (static - all except owner-only).
     */
    private static function coOwnerHasPermission(OrganizationPermission $permission): bool
    {
        $ownerOnlyPermissions = OrganizationPermission::ownerOnlyPermissions();

        return ! in_array($permission, $ownerOnlyPermissions, true);
    }

    /**
     * Check if admin has a custom-granted permission.
     */
    private static function adminHasPermission(User $user, Organization $organization, OrganizationPermission $permission): bool
    {
        return OrganizationUserPermission::where('organization_id', $organization->id)
            ->where('user_id', $user->id)
            ->where('permission', $permission->value)
            ->where('granted', true)
            ->exists();
    }

    /**
     * Grant permissions to a user.
     *
     * @param  array<OrganizationPermission|string>  $permissions
     */
    public static function grantPermissions(User $user, Organization $organization, array $permissions, User $grantedBy): void
    {
        foreach ($permissions as $permission) {
            OrganizationUserPermission::updateOrCreate(
                [
                    'organization_id' => $organization->id,
                    'user_id' => $user->id,
                    'permission' => $permission instanceof OrganizationPermission ? $permission->value : $permission,
                ],
                [
                    'granted' => true,
                    'granted_by' => $grantedBy->id,
                    'granted_at' => now(),
                ]
            );
        }
    }

    /**
     * Revoke permissions from a user.
     *
     * @param  array<OrganizationPermission|string>  $permissions
     */
    public static function revokePermissions(User $user, Organization $organization, array $permissions): void
    {
        OrganizationUserPermission::where('organization_id', $organization->id)
            ->where('user_id', $user->id)
            ->whereIn('permission', array_map(
                fn ($p) => $p instanceof OrganizationPermission ? $p->value : $p,
                $permissions
            ))
            ->update(['granted' => false, 'granted_by' => null, 'granted_at' => null]);
    }

    /**
     * Sync permissions for a user (set exactly these permissions).
     *
     * @param  array<OrganizationPermission|string>  $grantedPermissions
     */
    public static function syncPermissions(User $user, Organization $organization, array $grantedPermissions, User $grantedBy): void
    {
        $allAssignable = OrganizationPermission::adminAssignablePermissions();

        foreach ($allAssignable as $permission) {
            $isGranted = in_array($permission, $grantedPermissions, true) ||
                         in_array($permission->value, $grantedPermissions, true);

            OrganizationUserPermission::updateOrCreate(
                [
                    'organization_id' => $organization->id,
                    'user_id' => $user->id,
                    'permission' => $permission->value,
                ],
                [
                    'granted' => $isGranted,
                    'granted_by' => $isGranted ? $grantedBy->id : null,
                    'granted_at' => $isGranted ? now() : null,
                ]
            );
        }
    }

    /**
     * Get all granted permissions for a user.
     *
     * @return array<string>
     */
    public static function getGrantedPermissions(User $user, Organization $organization): array
    {
        return OrganizationUserPermission::where('organization_id', $organization->id)
            ->where('user_id', $user->id)
            ->where('granted', true)
            ->pluck('permission')
            ->toArray();
    }

    /**
     * Get all granted permissions as enum instances for a user.
     *
     * @return array<OrganizationPermission>
     */
    public static function getGrantedPermissionsAsEnums(User $user, Organization $organization): array
    {
        $permissions = self::getGrantedPermissions($user, $organization);

        return array_filter(
            array_map(fn ($p) => OrganizationPermission::tryFrom($p), $permissions)
        );
    }

    /**
     * Remove all custom permissions for a user in an organization.
     */
    public static function removeAllPermissions(User $user, Organization $organization): void
    {
        OrganizationUserPermission::where('organization_id', $organization->id)
            ->where('user_id', $user->id)
            ->delete();
    }

    /**
     * Check if user can manage another user's permissions (must be owner or co_owner).
     */
    public static function canManagePermissions(User $manager, Organization $organization): bool
    {
        return self::isAtLeastRole($manager, $organization, 'co_owner');
    }

    /**
     * Get all assignable permissions with their current grant status for a user.
     *
     * @return array<array{permission: OrganizationPermission, granted: bool}>
     */
    public static function getPermissionsWithStatus(User $user, Organization $organization): array
    {
        $grantedPermissions = self::getGrantedPermissions($user, $organization);

        return array_map(fn ($permission) => [
            'permission' => $permission,
            'value' => $permission->value,
            'label' => $permission->label(),
            'category' => $permission->category(),
            'granted' => in_array($permission->value, $grantedPermissions, true),
        ], OrganizationPermission::adminAssignablePermissions());
    }
}
