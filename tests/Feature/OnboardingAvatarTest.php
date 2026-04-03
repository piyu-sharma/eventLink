<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('r2');
});

test('avatar upload requires authentication', function () {
    $response = $this->postJson('/onboarding/avatar', []);

    $response->assertUnauthorized();
});

test('avatar upload validates file is required', function () {
    $user = User::factory()->create(['onboarding_completed' => false]);

    $response = $this->actingAs($user)->postJson('/onboarding/avatar', []);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['avatar']);
});

test('avatar upload rejects non-image files', function () {
    $user = User::factory()->create(['onboarding_completed' => false]);
    $file = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

    $response = $this->actingAs($user)->postJson('/onboarding/avatar', [
        'avatar' => $file,
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['avatar']);
});

test('avatar upload rejects files over 2MB', function () {
    $user = User::factory()->create(['onboarding_completed' => false]);
    $file = UploadedFile::fake()->image('avatar.jpg')->size(3000); // 3MB

    $response = $this->actingAs($user)->postJson('/onboarding/avatar', [
        'avatar' => $file,
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['avatar']);
});

test('avatar upload accepts valid jpeg image', function () {
    $user = User::factory()->create(['onboarding_completed' => false]);
    $file = UploadedFile::fake()->image('avatar.jpg', 200, 200)->size(500);

    $response = $this->actingAs($user)->postJson('/onboarding/avatar', [
        'avatar' => $file,
    ]);

    $response->assertSuccessful();
    $response->assertJsonStructure(['success', 'avatar_url']);
    $response->assertJson(['success' => true]);
});

test('avatar upload accepts valid png image', function () {
    $user = User::factory()->create(['onboarding_completed' => false]);
    $file = UploadedFile::fake()->image('avatar.png', 200, 200)->size(500);

    $response = $this->actingAs($user)->postJson('/onboarding/avatar', [
        'avatar' => $file,
    ]);

    $response->assertSuccessful();
    $response->assertJson(['success' => true]);
});

test('avatar upload updates user avatar_path', function () {
    $user = User::factory()->create(['onboarding_completed' => false, 'avatar_path' => null]);
    $file = UploadedFile::fake()->image('avatar.jpg', 200, 200)->size(500);

    $response = $this->actingAs($user)->postJson('/onboarding/avatar', [
        'avatar' => $file,
    ]);

    $response->assertSuccessful();
    $user->refresh();

    expect($user->avatar_path)->not->toBeNull();
});

test('avatar delete requires authentication', function () {
    $response = $this->deleteJson('/onboarding/avatar');

    $response->assertUnauthorized();
});

test('avatar delete clears user avatar_path', function () {
    $user = User::factory()->create([
        'onboarding_completed' => false,
        'avatar_path' => 'https://example.com/avatar.jpg',
    ]);

    $response = $this->actingAs($user)->deleteJson('/onboarding/avatar');

    $response->assertSuccessful();
    $response->assertJson(['success' => true]);

    $user->refresh();
    expect($user->avatar_path)->toBeNull();
});

test('avatar delete succeeds even when no avatar exists', function () {
    $user = User::factory()->create([
        'onboarding_completed' => false,
        'avatar_path' => null,
    ]);

    $response = $this->actingAs($user)->deleteJson('/onboarding/avatar');

    $response->assertSuccessful();
    $response->assertJson(['success' => true]);
});
