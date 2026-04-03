<?php

use App\Models\User;

it('creates a user with command line options', function () {
    $this->artisan('user:create', [
        '--name' => 'Test User',
        '--email' => 'testuser@example.com',
        '--password' => 'password123',
    ])
        ->assertSuccessful()
        ->expectsOutputToContain('User created successfully!');

    $this->assertDatabaseHas('users', [
        'email' => 'testuser@example.com',
        'full_name' => 'Test User',
        'onboarding_completed' => true,
    ]);
});

it('fails when email already exists', function () {
    User::factory()->create(['email' => 'existing@example.com']);

    $this->artisan('user:create', [
        '--name' => 'Another User',
        '--email' => 'existing@example.com',
        '--password' => 'password123',
    ])
        ->assertFailed()
        ->expectsOutputToContain('The email has already been taken.');
});

it('fails when password is too short', function () {
    $this->artisan('user:create', [
        '--name' => 'Test User',
        '--email' => 'shortpass@example.com',
        '--password' => 'short',
    ])
        ->assertFailed()
        ->expectsOutputToContain('password');
});

it('sets onboarding_completed to true', function () {
    $this->artisan('user:create', [
        '--name' => 'Onboarding Test',
        '--email' => 'onboarding@example.com',
        '--password' => 'password123',
    ])->assertSuccessful();

    $user = User::where('email', 'onboarding@example.com')->first();

    expect($user->onboarding_completed)->toBeTrue();
});
