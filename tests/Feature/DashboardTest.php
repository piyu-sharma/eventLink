<?php

use App\Models\Organization;
use App\Models\User;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

test('guests are redirected to the login page', function () {
    $response = $this->get(route('home'));
    $response->assertRedirect(route('login'));
});

test('authenticated users without onboarding are redirected to onboarding', function () {
    $user = User::factory()->onboardingIncomplete()->create();
    $this->actingAs($user);

    $response = $this->get(route('home'));
    $response->assertRedirect(route('onboarding.basic'));
});

test('authenticated users without organization can visit home', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('home'));
    $response->assertStatus(200);
});

test('authenticated users with organization can visit home', function () {
    $user = User::factory()->create();

    // Create organization manually to avoid factory dependencies
    $organization = Organization::create([
        'name' => 'Test Organization',
        'slug' => 'test-organization-'.uniqid(),
        'is_active' => true,
    ]);
    $organization->users()->attach($user->id, ['role' => 'owner']);
    $user->update(['active_organization_id' => $organization->id]);

    $this->actingAs($user);

    $response = $this->get(route('home'));
    $response->assertStatus(200);
});
