<?php

use App\Models\Organization;
use App\Models\User;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->owner = User::factory()->create();

    $this->organization = Organization::factory()->create([
        'owner_id' => $this->owner->id,
    ]);

    $this->organization->users()->attach($this->owner->id, [
        'role' => 'owner',
        'joined_at' => now(),
    ]);
});

test('owner can access manage page', function () {
    $response = $this->actingAs($this->owner)
        ->get(route('org.manage', $this->organization));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('organization/Manage')
        ->has('organization')
        ->has('canManage')
        ->has('management')
        ->has('teams')
    );
});

test('regular member can access manage page', function () {
    $member = User::factory()->create();
    $this->organization->users()->attach($member->id, [
        'role' => 'member',
        'joined_at' => now(),
    ]);

    $response = $this->actingAs($member)
        ->get(route('org.manage', $this->organization));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('organization/Manage')
    );
});

test('canManage is true for owner', function () {
    $response = $this->actingAs($this->owner)
        ->get(route('org.manage', $this->organization));

    $response->assertInertia(fn ($page) => $page
        ->where('canManage', true)
    );
});

test('canManage is true for co-owner', function () {
    $coOwner = User::factory()->create();
    $this->organization->users()->attach($coOwner->id, [
        'role' => 'co_owner',
        'joined_at' => now(),
    ]);

    $response = $this->actingAs($coOwner)
        ->get(route('org.manage', $this->organization));

    $response->assertInertia(fn ($page) => $page
        ->where('canManage', true)
    );
});

test('canManage is true for admin', function () {
    $admin = User::factory()->create();
    $this->organization->users()->attach($admin->id, [
        'role' => 'admin',
        'joined_at' => now(),
    ]);

    $response = $this->actingAs($admin)
        ->get(route('org.manage', $this->organization));

    $response->assertInertia(fn ($page) => $page
        ->where('canManage', true)
    );
});

test('canManage is false for regular member', function () {
    $member = User::factory()->create();
    $this->organization->users()->attach($member->id, [
        'role' => 'member',
        'joined_at' => now(),
    ]);

    $response = $this->actingAs($member)
        ->get(route('org.manage', $this->organization));

    $response->assertInertia(fn ($page) => $page
        ->where('canManage', false)
    );
});

test('non-member gets 403', function () {
    $nonMember = User::factory()->create();

    $response = $this->actingAs($nonMember)
        ->get(route('org.manage', $this->organization));

    $response->assertForbidden();
});

test('unauthenticated user is redirected to login', function () {
    $response = $this->get(route('org.manage', $this->organization));

    $response->assertRedirect(route('login'));
});
