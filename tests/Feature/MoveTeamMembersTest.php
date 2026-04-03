<?php

use App\Models\Organization;
use App\Models\Team;
use App\Models\TeamUser;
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

    // Create an admin user
    $this->admin = User::factory()->create();
    $this->organization->users()->attach($this->admin->id, [
        'role' => 'admin',
        'joined_at' => now(),
    ]);

    // Create core team and regular team
    $this->coreTeam = Team::factory()->create([
        'organization_id' => $this->organization->id,
        'name' => 'Core Team',
        'is_core_team' => true,
    ]);

    $this->regularTeam = Team::factory()->create([
        'organization_id' => $this->organization->id,
        'name' => 'Marketing Team',
        'is_core_team' => false,
    ]);

    // Create a regular member
    $this->member = User::factory()->create();
    $this->organization->users()->attach($this->member->id, [
        'role' => 'member',
        'joined_at' => now(),
    ]);

    // Add owner and member to core team
    TeamUser::create([
        'team_id' => $this->coreTeam->id,
        'user_id' => $this->owner->id,
        'role' => 'lead',
        'joined_at' => now(),
    ]);

    TeamUser::create([
        'team_id' => $this->coreTeam->id,
        'user_id' => $this->member->id,
        'role' => 'member',
        'joined_at' => now(),
    ]);
});

test('admin can move a member between teams', function () {
    $response = $this->actingAs($this->admin)->post(
        "/org/{$this->organization->slug}/settings/teams/move-members",
        [
            'moves' => [
                [
                    'userId' => $this->member->id,
                    'fromTeamId' => $this->coreTeam->id,
                    'toTeamId' => $this->regularTeam->id,
                ],
            ],
        ]
    );

    $response->assertRedirect();
    $response->assertSessionHas('success');

    // Verify member is now in the regular team
    $this->assertDatabaseHas('team_user', [
        'team_id' => $this->regularTeam->id,
        'user_id' => $this->member->id,
    ]);

    // Verify member is no longer in core team
    $this->assertDatabaseMissing('team_user', [
        'team_id' => $this->coreTeam->id,
        'user_id' => $this->member->id,
    ]);
});

test('primary owner cannot be moved from core team', function () {
    $response = $this->actingAs($this->admin)->post(
        "/org/{$this->organization->slug}/settings/teams/move-members",
        [
            'moves' => [
                [
                    'userId' => $this->owner->id,
                    'fromTeamId' => $this->coreTeam->id,
                    'toTeamId' => $this->regularTeam->id,
                ],
            ],
        ]
    );

    $response->assertRedirect();
    $response->assertSessionHasErrors('moves');

    // Verify owner is still in core team
    $this->assertDatabaseHas('team_user', [
        'team_id' => $this->coreTeam->id,
        'user_id' => $this->owner->id,
    ]);
});

test('team ids must belong to the organization', function () {
    // Create another organization's team
    $otherOrg = Organization::factory()->create();
    $otherTeam = Team::factory()->create([
        'organization_id' => $otherOrg->id,
    ]);

    $response = $this->actingAs($this->admin)->post(
        "/org/{$this->organization->slug}/settings/teams/move-members",
        [
            'moves' => [
                [
                    'userId' => $this->member->id,
                    'fromTeamId' => $this->coreTeam->id,
                    'toTeamId' => $otherTeam->id,
                ],
            ],
        ]
    );

    $response->assertRedirect();
    $response->assertSessionHasErrors('moves');
});

test('non-admin cannot move members', function () {
    // Create a regular member user
    $regularUser = User::factory()->create();
    $this->organization->users()->attach($regularUser->id, [
        'role' => 'member',
        'joined_at' => now(),
    ]);

    $response = $this->actingAs($regularUser)->post(
        "/org/{$this->organization->slug}/settings/teams/move-members",
        [
            'moves' => [
                [
                    'userId' => $this->member->id,
                    'fromTeamId' => $this->coreTeam->id,
                    'toTeamId' => $this->regularTeam->id,
                ],
            ],
        ]
    );

    $response->assertForbidden();
});

test('moves array is required', function () {
    $response = $this->actingAs($this->admin)->post(
        "/org/{$this->organization->slug}/settings/teams/move-members",
        [
            'moves' => [],
        ]
    );

    $response->assertSessionHasErrors('moves');
});

test('move must include valid user id', function () {
    $response = $this->actingAs($this->admin)->post(
        "/org/{$this->organization->slug}/settings/teams/move-members",
        [
            'moves' => [
                [
                    'userId' => 'invalid-uuid',
                    'fromTeamId' => $this->coreTeam->id,
                    'toTeamId' => $this->regularTeam->id,
                ],
            ],
        ]
    );

    $response->assertSessionHasErrors('moves.0.userId');
});
