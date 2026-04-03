<?php

use App\Models\Organization;
use App\Models\OrganizationAuthorization;
use App\Models\Team;
use App\Models\User;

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

    // Create non-core team
    $this->team = Team::factory()->create([
        'organization_id' => $this->organization->id,
        'is_core_team' => false,
        'name' => 'Original Name',
        'description' => 'Original Description',
    ]);

    // Create authorization module
    $this->authorization = OrganizationAuthorization::create([
        'code' => 'test_module',
        'name' => 'Test Module',
        'description' => 'A test module',
        'sequence' => 1,
        'is_active' => true,
    ]);
});

test('owner can update team name and description', function () {
    $this->actingAs($this->owner)
        ->put(route('org.settings.teams.update', [
            'organization' => $this->organization->slug,
            'team' => $this->team->id,
        ]), [
            'name' => 'Updated Name',
            'description' => 'Updated Description',
            'modules' => [],
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->team->refresh();
    expect($this->team->name)->toBe('Updated Name');
    expect($this->team->description)->toBe('Updated Description');
});

test('owner can update team module authorizations', function () {
    $this->actingAs($this->owner)
        ->put(route('org.settings.teams.update', [
            'organization' => $this->organization->slug,
            'team' => $this->team->id,
        ]), [
            'name' => 'Test Team',
            'description' => null,
            'modules' => [
                [
                    'authorization_id' => $this->authorization->id,
                    'permission_level' => 'edit',
                ],
            ],
        ])
        ->assertRedirect();

    expect($this->team->authorizations()->count())->toBe(1);
    expect($this->team->authorizations()->first()->permission_level)->toBe('edit');
});

test('prevents editing core team', function () {
    $coreTeam = Team::factory()->create([
        'organization_id' => $this->organization->id,
        'is_core_team' => true,
    ]);

    $this->actingAs($this->owner)
        ->put(route('org.settings.teams.update', [
            'organization' => $this->organization->slug,
            'team' => $coreTeam->id,
        ]), [
            'name' => 'New Name',
            'modules' => [],
        ])
        ->assertSessionHasErrors('team');
});

test('returns 404 for team from different organization', function () {
    $otherOrg = Organization::factory()->create();
    $otherTeam = Team::factory()->create(['organization_id' => $otherOrg->id]);

    $this->actingAs($this->owner)
        ->put(route('org.settings.teams.update', [
            'organization' => $this->organization->slug,
            'team' => $otherTeam->id,
        ]), [
            'name' => 'New Name',
            'modules' => [],
        ])
        ->assertNotFound();
});

test('prevents regular member from updating team', function () {
    $member = User::factory()->create();
    $this->organization->users()->attach($member->id, [
        'role' => 'member',
        'joined_at' => now(),
    ]);

    $this->actingAs($member)
        ->put(route('org.settings.teams.update', [
            'organization' => $this->organization->slug,
            'team' => $this->team->id,
        ]), [
            'name' => 'New Name',
            'modules' => [],
        ])
        ->assertForbidden();
});

test('validates required team name', function () {
    $this->actingAs($this->owner)
        ->put(route('org.settings.teams.update', [
            'organization' => $this->organization->slug,
            'team' => $this->team->id,
        ]), [
            'name' => '',
            'modules' => [],
        ])
        ->assertSessionHasErrors('name');
});

test('validates name max length', function () {
    $this->actingAs($this->owner)
        ->put(route('org.settings.teams.update', [
            'organization' => $this->organization->slug,
            'team' => $this->team->id,
        ]), [
            'name' => str_repeat('a', 256),
            'modules' => [],
        ])
        ->assertSessionHasErrors('name');
});

test('validates module authorization exists', function () {
    $this->actingAs($this->owner)
        ->put(route('org.settings.teams.update', [
            'organization' => $this->organization->slug,
            'team' => $this->team->id,
        ]), [
            'name' => 'Test',
            'modules' => [
                ['authorization_id' => 'non-existent-uuid', 'permission_level' => 'view'],
            ],
        ])
        ->assertSessionHasErrors('modules.0.authorization_id');
});

test('validates permission level values', function () {
    $this->actingAs($this->owner)
        ->put(route('org.settings.teams.update', [
            'organization' => $this->organization->slug,
            'team' => $this->team->id,
        ]), [
            'name' => 'Test',
            'modules' => [
                ['authorization_id' => $this->authorization->id, 'permission_level' => 'invalid'],
            ],
        ])
        ->assertSessionHasErrors('modules.0.permission_level');
});

test('admin can update team', function () {
    $admin = User::factory()->create();
    $this->organization->users()->attach($admin->id, [
        'role' => 'admin',
        'joined_at' => now(),
    ]);

    $this->actingAs($admin)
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

test('co-owner can update team', function () {
    $coOwner = User::factory()->create();
    $this->organization->users()->attach($coOwner->id, [
        'role' => 'co_owner',
        'joined_at' => now(),
    ]);

    $this->actingAs($coOwner)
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

test('replaces all authorizations on update', function () {
    // Add existing authorization
    $this->team->authorizations()->create([
        'authorization_id' => $this->authorization->id,
        'permission_level' => 'view',
    ]);

    $newAuth = OrganizationAuthorization::create([
        'code' => 'another_module',
        'name' => 'Another Module',
        'description' => 'Another test module',
        'sequence' => 2,
        'is_active' => true,
    ]);

    $this->actingAs($this->owner)
        ->put(route('org.settings.teams.update', [
            'organization' => $this->organization->slug,
            'team' => $this->team->id,
        ]), [
            'name' => 'Test',
            'modules' => [
                ['authorization_id' => $newAuth->id, 'permission_level' => 'edit'],
            ],
        ])
        ->assertRedirect();

    $this->team->refresh();
    expect($this->team->authorizations()->count())->toBe(1);
    expect($this->team->authorizations()->first()->authorization_id)->toBe($newAuth->id);
});

test('can set description to null', function () {
    $this->team->update(['description' => 'Has description']);

    $this->actingAs($this->owner)
        ->put(route('org.settings.teams.update', [
            'organization' => $this->organization->slug,
            'team' => $this->team->id,
        ]), [
            'name' => 'Test',
            'description' => null,
            'modules' => [],
        ])
        ->assertRedirect();

    expect($this->team->fresh()->description)->toBeNull();
});

test('can clear all module authorizations', function () {
    // Add existing authorization
    $this->team->authorizations()->create([
        'authorization_id' => $this->authorization->id,
        'permission_level' => 'view',
    ]);

    $this->actingAs($this->owner)
        ->put(route('org.settings.teams.update', [
            'organization' => $this->organization->slug,
            'team' => $this->team->id,
        ]), [
            'name' => 'Test',
            'modules' => [],
        ])
        ->assertRedirect();

    expect($this->team->fresh()->authorizations()->count())->toBe(0);
});
