<?php

use App\Enums\OrganizationPermission;
use App\Models\Organization;
use App\Models\OrganizationAuthorization;
use App\Models\Team;
use App\Models\User;
use App\Services\OrganizationPermissionService;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    // Create the organization owner
    $this->owner = User::factory()->create();

    // Create the organization
    $this->organization = Organization::factory()->create([
        'owner_id' => $this->owner->id,
    ]);

    // Attach the owner to the organization
    $this->organization->users()->attach($this->owner->id, [
        'role' => 'owner',
        'joined_at' => now(),
    ]);

    // Create a co-owner
    $this->coOwner = User::factory()->create();
    $this->organization->users()->attach($this->coOwner->id, [
        'role' => 'co_owner',
        'joined_at' => now(),
    ]);

    // Create an admin
    $this->admin = User::factory()->create();
    $this->organization->users()->attach($this->admin->id, [
        'role' => 'admin',
        'joined_at' => now(),
    ]);

    // Create a member
    $this->member = User::factory()->create();
    $this->organization->users()->attach($this->member->id, [
        'role' => 'member',
        'joined_at' => now(),
    ]);

    // Create non-core team
    $this->team = Team::factory()->create([
        'organization_id' => $this->organization->id,
        'is_core_team' => false,
    ]);

    // Create authorization module for team tests
    $this->authorization = OrganizationAuthorization::create([
        'code' => 'test_module',
        'name' => 'Test Module',
        'description' => 'A test module',
        'sequence' => 1,
        'is_active' => true,
    ]);
});

// ==========================================
// Permission Service Tests
// ==========================================

test('owner has all permissions', function () {
    foreach (OrganizationPermission::cases() as $permission) {
        expect(OrganizationPermissionService::hasPermission(
            $this->owner,
            $this->organization,
            $permission
        ))->toBeTrue("Owner should have permission: {$permission->value}");
    }
});

test('co_owner has most permissions except owner-only ones', function () {
    $ownerOnlyPermissions = OrganizationPermission::ownerOnlyPermissions();

    foreach (OrganizationPermission::cases() as $permission) {
        $hasPermission = OrganizationPermissionService::hasPermission(
            $this->coOwner,
            $this->organization,
            $permission
        );

        if (in_array($permission, $ownerOnlyPermissions, true)) {
            expect($hasPermission)->toBeFalse("Co-owner should NOT have owner-only permission: {$permission->value}");
        } else {
            expect($hasPermission)->toBeTrue("Co-owner should have permission: {$permission->value}");
        }
    }
});

test('admin without grants has no permissions by default', function () {
    foreach (OrganizationPermission::adminAssignablePermissions() as $permission) {
        expect(OrganizationPermissionService::hasPermission(
            $this->admin,
            $this->organization,
            $permission
        ))->toBeFalse("Admin without grants should NOT have permission: {$permission->value}");
    }
});

test('member has no organization-level permissions', function () {
    foreach (OrganizationPermission::cases() as $permission) {
        expect(OrganizationPermissionService::hasPermission(
            $this->member,
            $this->organization,
            $permission
        ))->toBeFalse("Member should NOT have permission: {$permission->value}");
    }
});

test('non-member has no permissions', function () {
    $nonMember = User::factory()->create();

    foreach (OrganizationPermission::cases() as $permission) {
        expect(OrganizationPermissionService::hasPermission(
            $nonMember,
            $this->organization,
            $permission
        ))->toBeFalse("Non-member should NOT have permission: {$permission->value}");
    }
});

// ==========================================
// Grant/Revoke Permission Tests
// ==========================================

test('can grant permissions to admin', function () {
    $permissionsToGrant = [
        OrganizationPermission::EditTeams,
        OrganizationPermission::CreateTeams,
    ];

    OrganizationPermissionService::grantPermissions(
        $this->admin,
        $this->organization,
        $permissionsToGrant,
        $this->owner
    );

    expect(OrganizationPermissionService::hasPermission(
        $this->admin,
        $this->organization,
        OrganizationPermission::EditTeams
    ))->toBeTrue();

    expect(OrganizationPermissionService::hasPermission(
        $this->admin,
        $this->organization,
        OrganizationPermission::CreateTeams
    ))->toBeTrue();

    expect(OrganizationPermissionService::hasPermission(
        $this->admin,
        $this->organization,
        OrganizationPermission::DeleteTeams
    ))->toBeFalse();
});

test('can revoke permissions from admin', function () {
    // First grant some permissions
    OrganizationPermissionService::grantPermissions(
        $this->admin,
        $this->organization,
        [OrganizationPermission::EditTeams, OrganizationPermission::CreateTeams],
        $this->owner
    );

    // Verify they have the permissions
    expect(OrganizationPermissionService::hasPermission(
        $this->admin,
        $this->organization,
        OrganizationPermission::EditTeams
    ))->toBeTrue();

    // Revoke one permission
    OrganizationPermissionService::revokePermissions(
        $this->admin,
        $this->organization,
        [OrganizationPermission::EditTeams]
    );

    // Verify it's revoked
    expect(OrganizationPermissionService::hasPermission(
        $this->admin,
        $this->organization,
        OrganizationPermission::EditTeams
    ))->toBeFalse();

    // Verify the other one still exists
    expect(OrganizationPermissionService::hasPermission(
        $this->admin,
        $this->organization,
        OrganizationPermission::CreateTeams
    ))->toBeTrue();
});

test('can sync permissions for admin', function () {
    // First grant some permissions
    OrganizationPermissionService::grantPermissions(
        $this->admin,
        $this->organization,
        [OrganizationPermission::EditTeams, OrganizationPermission::CreateTeams],
        $this->owner
    );

    // Sync to a different set of permissions
    OrganizationPermissionService::syncPermissions(
        $this->admin,
        $this->organization,
        [OrganizationPermission::DeleteTeams, OrganizationPermission::InviteMembers],
        $this->owner
    );

    // Old permissions should be revoked
    expect(OrganizationPermissionService::hasPermission(
        $this->admin,
        $this->organization,
        OrganizationPermission::EditTeams
    ))->toBeFalse();

    expect(OrganizationPermissionService::hasPermission(
        $this->admin,
        $this->organization,
        OrganizationPermission::CreateTeams
    ))->toBeFalse();

    // New permissions should be granted
    expect(OrganizationPermissionService::hasPermission(
        $this->admin,
        $this->organization,
        OrganizationPermission::DeleteTeams
    ))->toBeTrue();

    expect(OrganizationPermissionService::hasPermission(
        $this->admin,
        $this->organization,
        OrganizationPermission::InviteMembers
    ))->toBeTrue();
});

test('can get granted permissions for admin', function () {
    OrganizationPermissionService::grantPermissions(
        $this->admin,
        $this->organization,
        [OrganizationPermission::EditTeams, OrganizationPermission::CreateTeams],
        $this->owner
    );

    $granted = OrganizationPermissionService::getGrantedPermissions($this->admin, $this->organization);

    expect($granted)->toContain('edit_teams');
    expect($granted)->toContain('create_teams');
    expect(count($granted))->toBe(2);
});

// ==========================================
// Role Hierarchy Tests
// ==========================================

test('getUserRole returns correct role', function () {
    expect(OrganizationPermissionService::getUserRole($this->owner, $this->organization))->toBe('owner');
    expect(OrganizationPermissionService::getUserRole($this->coOwner, $this->organization))->toBe('co_owner');
    expect(OrganizationPermissionService::getUserRole($this->admin, $this->organization))->toBe('admin');
    expect(OrganizationPermissionService::getUserRole($this->member, $this->organization))->toBe('member');

    $nonMember = User::factory()->create();
    expect(OrganizationPermissionService::getUserRole($nonMember, $this->organization))->toBeNull();
});

test('isAtLeastRole checks role hierarchy correctly', function () {
    // Owner is at least every role
    expect(OrganizationPermissionService::isAtLeastRole($this->owner, $this->organization, 'owner'))->toBeTrue();
    expect(OrganizationPermissionService::isAtLeastRole($this->owner, $this->organization, 'co_owner'))->toBeTrue();
    expect(OrganizationPermissionService::isAtLeastRole($this->owner, $this->organization, 'admin'))->toBeTrue();
    expect(OrganizationPermissionService::isAtLeastRole($this->owner, $this->organization, 'member'))->toBeTrue();

    // Co-owner is at least co_owner, admin, member but not owner
    expect(OrganizationPermissionService::isAtLeastRole($this->coOwner, $this->organization, 'owner'))->toBeFalse();
    expect(OrganizationPermissionService::isAtLeastRole($this->coOwner, $this->organization, 'co_owner'))->toBeTrue();
    expect(OrganizationPermissionService::isAtLeastRole($this->coOwner, $this->organization, 'admin'))->toBeTrue();
    expect(OrganizationPermissionService::isAtLeastRole($this->coOwner, $this->organization, 'member'))->toBeTrue();

    // Admin is at least admin, member but not owner or co_owner
    expect(OrganizationPermissionService::isAtLeastRole($this->admin, $this->organization, 'owner'))->toBeFalse();
    expect(OrganizationPermissionService::isAtLeastRole($this->admin, $this->organization, 'co_owner'))->toBeFalse();
    expect(OrganizationPermissionService::isAtLeastRole($this->admin, $this->organization, 'admin'))->toBeTrue();
    expect(OrganizationPermissionService::isAtLeastRole($this->admin, $this->organization, 'member'))->toBeTrue();

    // Member is only at least member
    expect(OrganizationPermissionService::isAtLeastRole($this->member, $this->organization, 'owner'))->toBeFalse();
    expect(OrganizationPermissionService::isAtLeastRole($this->member, $this->organization, 'co_owner'))->toBeFalse();
    expect(OrganizationPermissionService::isAtLeastRole($this->member, $this->organization, 'admin'))->toBeFalse();
    expect(OrganizationPermissionService::isAtLeastRole($this->member, $this->organization, 'member'))->toBeTrue();
});

test('canManagePermissions is true for owner and co_owner', function () {
    expect(OrganizationPermissionService::canManagePermissions($this->owner, $this->organization))->toBeTrue();
    expect(OrganizationPermissionService::canManagePermissions($this->coOwner, $this->organization))->toBeTrue();
    expect(OrganizationPermissionService::canManagePermissions($this->admin, $this->organization))->toBeFalse();
    expect(OrganizationPermissionService::canManagePermissions($this->member, $this->organization))->toBeFalse();
});

// ==========================================
// Team Permission Integration Tests
// ==========================================

test('owner can edit team without explicit permission', function () {
    $this->actingAs($this->owner)
        ->put(route('org.settings.teams.update', [
            'organization' => $this->organization->slug,
            'team' => $this->team->id,
        ]), [
            'name' => 'Owner Updated',
            'modules' => [],
        ])
        ->assertRedirect();

    expect($this->team->fresh()->name)->toBe('Owner Updated');
});

test('co_owner can edit team without explicit permission', function () {
    $this->actingAs($this->coOwner)
        ->put(route('org.settings.teams.update', [
            'organization' => $this->organization->slug,
            'team' => $this->team->id,
        ]), [
            'name' => 'CoOwner Updated',
            'modules' => [],
        ])
        ->assertRedirect();

    expect($this->team->fresh()->name)->toBe('CoOwner Updated');
});

test('admin without edit_teams permission cannot edit team', function () {
    $this->actingAs($this->admin)
        ->put(route('org.settings.teams.update', [
            'organization' => $this->organization->slug,
            'team' => $this->team->id,
        ]), [
            'name' => 'Admin Updated',
            'modules' => [],
        ])
        ->assertForbidden();
});

test('admin with edit_teams permission can edit team', function () {
    // Grant edit_teams permission
    OrganizationPermissionService::grantPermissions(
        $this->admin,
        $this->organization,
        [OrganizationPermission::EditTeams],
        $this->owner
    );

    $this->actingAs($this->admin)
        ->put(route('org.settings.teams.update', [
            'organization' => $this->organization->slug,
            'team' => $this->team->id,
        ]), [
            'name' => 'Admin Updated',
            'modules' => [],
        ])
        ->assertRedirect();

    expect($this->team->fresh()->name)->toBe('Admin Updated');
});

test('member cannot edit team', function () {
    $this->actingAs($this->member)
        ->put(route('org.settings.teams.update', [
            'organization' => $this->organization->slug,
            'team' => $this->team->id,
        ]), [
            'name' => 'Member Updated',
            'modules' => [],
        ])
        ->assertForbidden();
});

// ==========================================
// API Permission Management Tests
// ==========================================

test('owner can get member permissions', function () {
    $this->actingAs($this->owner)
        ->get(route('org.settings.members.permissions', [
            'organization' => $this->organization->slug,
            'user' => $this->admin->id,
        ]))
        ->assertOk()
        ->assertJsonStructure([
            'member' => ['id', 'name', 'email', 'avatar', 'role'],
            'permissions',
        ]);
});

test('co_owner can get member permissions', function () {
    $this->actingAs($this->coOwner)
        ->get(route('org.settings.members.permissions', [
            'organization' => $this->organization->slug,
            'user' => $this->admin->id,
        ]))
        ->assertOk();
});

test('admin cannot get member permissions', function () {
    $this->actingAs($this->admin)
        ->get(route('org.settings.members.permissions', [
            'organization' => $this->organization->slug,
            'user' => $this->admin->id,
        ]))
        ->assertForbidden();
});

test('owner can update member permissions', function () {
    $this->actingAs($this->owner)
        ->put(route('org.settings.members.permissions.update', [
            'organization' => $this->organization->slug,
            'user' => $this->admin->id,
        ]), [
            'permissions' => ['edit_teams', 'create_teams'],
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(OrganizationPermissionService::hasPermission(
        $this->admin,
        $this->organization,
        OrganizationPermission::EditTeams
    ))->toBeTrue();

    expect(OrganizationPermissionService::hasPermission(
        $this->admin,
        $this->organization,
        OrganizationPermission::CreateTeams
    ))->toBeTrue();
});

test('cannot update non-admin member permissions', function () {
    $this->actingAs($this->owner)
        ->get(route('org.settings.members.permissions', [
            'organization' => $this->organization->slug,
            'user' => $this->member->id,
        ]))
        ->assertStatus(400);
});

test('validates permission values when updating', function () {
    $this->actingAs($this->owner)
        ->put(route('org.settings.members.permissions.update', [
            'organization' => $this->organization->slug,
            'user' => $this->admin->id,
        ]), [
            'permissions' => ['invalid_permission', 'another_invalid'],
        ])
        ->assertSessionHasErrors('permissions.0');
});

// ==========================================
// Invite Admin with Permissions Tests
// ==========================================

test('can invite admin with specific permissions', function () {
    $email = 'newadmin@example.com';

    $this->actingAs($this->owner)
        ->post(route('org.settings.teams.invite-admin', [
            'organization' => $this->organization->slug,
        ]), [
            'email' => $email,
            'permissions' => ['edit_teams', 'create_teams', 'invite_members'],
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    // Verify the invitation was created with permissions
    $invitation = \App\Models\OrganizationInvitation::where('email', $email)->first();
    expect($invitation)->not->toBeNull();
    expect($invitation->permissions)->toContain('edit_teams');
    expect($invitation->permissions)->toContain('create_teams');
    expect($invitation->permissions)->toContain('invite_members');
});

test('validates permission values when inviting admin', function () {
    $this->actingAs($this->owner)
        ->post(route('org.settings.teams.invite-admin', [
            'organization' => $this->organization->slug,
        ]), [
            'email' => 'test@example.com',
            'permissions' => ['invalid_permission'],
        ])
        ->assertSessionHasErrors('permissions.0');
});
