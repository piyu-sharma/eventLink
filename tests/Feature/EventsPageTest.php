<?php

use App\Models\Event;
use App\Models\Organization;
use App\Models\User;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    // Create the organization owner
    $this->owner = User::factory()->create([
        'onboarding_completed' => true,
    ]);

    // Create the organization
    $this->organization = Organization::factory()->create([
        'owner_id' => $this->owner->id,
    ]);

    // Attach the owner to the organization
    $this->organization->users()->attach($this->owner->id, [
        'role' => 'owner',
        'joined_at' => now(),
    ]);
});

test('events page displays all events from user organizations', function () {
    // Create events for the organization
    $event1 = Event::factory()->create([
        'organization_id' => $this->organization->id,
        'stage_id' => null,
        'name' => 'First Event',
        'status' => 'ongoing',
    ]);

    $event2 = Event::factory()->create([
        'organization_id' => $this->organization->id,
        'stage_id' => null,
        'name' => 'Second Event',
        'status' => 'ongoing',
    ]);

    $response = $this->actingAs($this->owner)
        ->get(route('events.index'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('organization/Events')
        ->has('events')
        ->has('events.data', 2)
        ->has('organizations', 1)
        ->has('currentSort')
    );
});

test('events page shows empty state when no events', function () {
    $response = $this->actingAs($this->owner)
        ->get(route('events.index'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('organization/Events')
        ->has('events.data', 0)
    );
});

test('events can be sorted by different criteria', function () {
    Event::factory()->create([
        'organization_id' => $this->organization->id,
        'stage_id' => null,
        'name' => 'Alpha Event',
        'created_at' => now()->subDays(2),
    ]);

    Event::factory()->create([
        'organization_id' => $this->organization->id,
        'stage_id' => null,
        'name' => 'Beta Event',
        'created_at' => now(),
    ]);

    // Test sorting by name A-Z
    $response = $this->actingAs($this->owner)
        ->get(route('events.index', ['sort' => 'name_asc']));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->where('currentSort', 'name_asc')
        ->where('events.data.0.name', 'Alpha Event')
    );

    // Test sorting by name Z-A
    $response = $this->actingAs($this->owner)
        ->get(route('events.index', ['sort' => 'name_desc']));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->where('currentSort', 'name_desc')
        ->where('events.data.0.name', 'Beta Event')
    );
});

test('user can create an event', function () {
    $eventData = [
        'organization_id' => $this->organization->id,
        'name' => 'New Test Event',
        'description' => 'This is a test event',
        'start_date' => now()->addDays(7)->toDateTimeString(),
        'end_date' => now()->addDays(8)->toDateTimeString(),
        'venue' => 'Test Venue',
    ];

    $response = $this->actingAs($this->owner)
        ->post(route('events.store'), $eventData);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('events', [
        'name' => 'New Test Event',
        'organization_id' => $this->organization->id,
        'status' => 'ongoing',
    ]);
});

test('event creation requires valid organization', function () {
    $eventData = [
        'organization_id' => '00000000-0000-0000-0000-000000000000',
        'name' => 'New Test Event',
        'start_date' => now()->addDays(7)->toDateTimeString(),
        'end_date' => now()->addDays(8)->toDateTimeString(),
    ];

    $response = $this->actingAs($this->owner)
        ->post(route('events.store'), $eventData);

    $response->assertSessionHasErrors('organization_id');
});

test('event creation validates required fields', function () {
    $response = $this->actingAs($this->owner)
        ->post(route('events.store'), [
            'organization_id' => $this->organization->id,
        ]);

    $response->assertSessionHasErrors(['name', 'start_date', 'end_date']);
});

test('event creation validates end date is after start date', function () {
    $response = $this->actingAs($this->owner)
        ->post(route('events.store'), [
            'organization_id' => $this->organization->id,
            'name' => 'Test Event',
            'start_date' => now()->addDays(8)->toDateTimeString(),
            'end_date' => now()->addDays(7)->toDateTimeString(),
        ]);

    $response->assertSessionHasErrors('end_date');
});

test('user cannot create event in organization they do not belong to', function () {
    $otherOrg = Organization::factory()->create();

    $response = $this->actingAs($this->owner)
        ->post(route('events.store'), [
            'organization_id' => $otherOrg->id,
            'name' => 'Test Event',
            'start_date' => now()->addDays(7)->toDateTimeString(),
            'end_date' => now()->addDays(8)->toDateTimeString(),
        ]);

    $response->assertSessionHasErrors('organization_id');
});

test('events page requires authentication', function () {
    $response = $this->get(route('events.index'));

    $response->assertRedirect(route('login'));
});

test('events include organization name', function () {
    Event::factory()->create([
        'organization_id' => $this->organization->id,
        'stage_id' => null,
        'name' => 'Test Event',
    ]);

    $response = $this->actingAs($this->owner)
        ->get(route('events.index'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->where('events.data.0.organization_name', $this->organization->name)
        ->where('events.data.0.organization_slug', $this->organization->slug)
    );
});

test('events from multiple organizations are displayed', function () {
    // Create another organization
    $secondOrg = Organization::factory()->create([
        'owner_id' => $this->owner->id,
    ]);
    $this->owner->organizations()->attach($secondOrg->id, [
        'role' => 'admin',
        'joined_at' => now(),
    ]);

    // Create events for both organizations (without stage_id to avoid Stage factory issues)
    Event::factory()->create([
        'organization_id' => $this->organization->id,
        'stage_id' => null,
        'name' => 'Event from Org 1',
    ]);

    Event::factory()->create([
        'organization_id' => $secondOrg->id,
        'stage_id' => null,
        'name' => 'Event from Org 2',
    ]);

    $response = $this->actingAs($this->owner)
        ->get(route('events.index'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->has('events.data', 2)
        ->has('organizations', 2)
    );
});
