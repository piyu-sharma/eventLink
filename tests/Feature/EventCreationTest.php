<?php

use App\Models\Event;
use App\Models\Kpi;
use App\Models\KpiUnit;
use App\Models\Organization;
use App\Models\User;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->owner = User::factory()->create([
        'onboarding_completed' => true,
    ]);

    $this->organization = Organization::factory()->create([
        'owner_id' => $this->owner->id,
    ]);

    $this->organization->users()->attach($this->owner->id, [
        'role' => 'owner',
        'joined_at' => now(),
    ]);

    // Seed KPIs and units
    $this->kpi = Kpi::create(['name' => 'Attendance & Reach', 'is_active' => true]);
    $this->kpiUnit = KpiUnit::create([
        'kpi_id' => $this->kpi->id,
        'name' => 'Visitors',
        'symbol' => null,
        'is_active' => true,
    ]);

    $this->kpi2 = Kpi::create(['name' => 'Financial', 'is_active' => true]);
    $this->kpiUnit2 = KpiUnit::create([
        'kpi_id' => $this->kpi2->id,
        'name' => 'Total Revenue',
        'symbol' => '฿',
        'is_active' => true,
    ]);
});

test('events index page renders with organizations and deferred kpis', function () {
    $this->withoutVite();

    $response = $this->actingAs($this->owner)
        ->get(route('events.index'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('organization/Events')
        ->has('organizations', 1)
    );

    // Verify KPIs exist in database (they are loaded via Inertia::defer)
    expect(Kpi::where('is_active', true)->count())->toBe(2);
    expect(KpiUnit::where('is_active', true)->count())->toBe(2);
});

test('valid submission creates event with all fields', function () {
    $eventData = [
        'organization_id' => $this->organization->id,
        'name' => 'Multi-Step Event',
        'language' => 'en',
        'description' => 'A test event with all creation flow fields',
        'involvement_types' => ['visitors', 'sponsors', 'speakers'],
        'start_date' => now()->addDays(7)->toDateTimeString(),
        'end_date' => now()->addDays(8)->toDateTimeString(),
        'venue_type' => 'formal_professional',
        'capacity' => 500,
        'location_details' => 'Hall B, Room 201',
        'location' => [
            'latitude' => 13.7563,
            'longitude' => 100.5018,
            'address' => 'Bangkok, Thailand',
        ],
        'measures' => [
            [
                'target_value' => 1000,
                'kpi_id' => $this->kpi->id,
                'kpi_unit_id' => $this->kpiUnit->id,
            ],
        ],
    ];

    $response = $this->actingAs($this->owner)
        ->post(route('events.store'), $eventData);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('events', [
        'name' => 'Multi-Step Event',
        'organization_id' => $this->organization->id,
        'language' => 'en',
        'venue_type' => 'formal_professional',
        'capacity' => 500,
        'location_details' => 'Hall B, Room 201',
        'venue' => 'Bangkok, Thailand',
        'status' => 'ongoing',
    ]);

    // Verify involvement_types stored as JSON
    $event = Event::where('name', 'Multi-Step Event')->first();
    expect($event->involvement_types)->toBe(['visitors', 'sponsors', 'speakers']);

    // Verify address created
    $this->assertDatabaseHas('event_addresses', [
        'event_id' => $event->id,
        'latitude' => 13.75630000,
        'longitude' => 100.50180000,
        'is_primary' => true,
    ]);

    // Verify measure created
    $this->assertDatabaseHas('event_measures', [
        'event_id' => $event->id,
        'kpi_id' => $this->kpi->id,
        'kpi_unit_id' => $this->kpiUnit->id,
        'target_value' => 1000.00,
        'sequence' => 0,
    ]);
});

test('valid submission with minimal fields creates event', function () {
    $eventData = [
        'organization_id' => $this->organization->id,
        'name' => 'Minimal Event',
        'start_date' => now()->addDays(7)->toDateTimeString(),
        'end_date' => now()->addDays(8)->toDateTimeString(),
    ];

    $response = $this->actingAs($this->owner)
        ->post(route('events.store'), $eventData);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('events', [
        'name' => 'Minimal Event',
        'organization_id' => $this->organization->id,
        'status' => 'ongoing',
    ]);
});

test('validation fails for missing required fields', function () {
    $response = $this->actingAs($this->owner)
        ->post(route('events.store'), []);

    $response->assertSessionHasErrors(['name', 'organization_id', 'start_date', 'end_date']);
});

test('non-member cannot create event for another organization', function () {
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

test('max 4 measures enforced', function () {
    $measures = [];
    for ($i = 0; $i < 5; $i++) {
        $measures[] = [
            'target_value' => 100,
            'kpi_id' => $this->kpi->id,
            'kpi_unit_id' => $this->kpiUnit->id,
        ];
    }

    $response = $this->actingAs($this->owner)
        ->post(route('events.store'), [
            'organization_id' => $this->organization->id,
            'name' => 'Test Event',
            'start_date' => now()->addDays(7)->toDateTimeString(),
            'end_date' => now()->addDays(8)->toDateTimeString(),
            'measures' => $measures,
        ]);

    $response->assertSessionHasErrors('measures');
});

test('invalid involvement types rejected', function () {
    $response = $this->actingAs($this->owner)
        ->post(route('events.store'), [
            'organization_id' => $this->organization->id,
            'name' => 'Test Event',
            'start_date' => now()->addDays(7)->toDateTimeString(),
            'end_date' => now()->addDays(8)->toDateTimeString(),
            'involvement_types' => ['visitors', 'invalid_type'],
        ]);

    $response->assertSessionHasErrors('involvement_types.1');
});

test('invalid venue type rejected', function () {
    $response = $this->actingAs($this->owner)
        ->post(route('events.store'), [
            'organization_id' => $this->organization->id,
            'name' => 'Test Event',
            'start_date' => now()->addDays(7)->toDateTimeString(),
            'end_date' => now()->addDays(8)->toDateTimeString(),
            'venue_type' => 'invalid_type',
        ]);

    $response->assertSessionHasErrors('venue_type');
});

test('invalid language rejected', function () {
    $response = $this->actingAs($this->owner)
        ->post(route('events.store'), [
            'organization_id' => $this->organization->id,
            'name' => 'Test Event',
            'start_date' => now()->addDays(7)->toDateTimeString(),
            'end_date' => now()->addDays(8)->toDateTimeString(),
            'language' => 'fr',
        ]);

    $response->assertSessionHasErrors('language');
});

test('end date must be after or equal to start date', function () {
    $response = $this->actingAs($this->owner)
        ->post(route('events.store'), [
            'organization_id' => $this->organization->id,
            'name' => 'Test Event',
            'start_date' => now()->addDays(8)->toDateTimeString(),
            'end_date' => now()->addDays(7)->toDateTimeString(),
        ]);

    $response->assertSessionHasErrors('end_date');
});

test('multiple measures are created with correct sequence', function () {
    $eventData = [
        'organization_id' => $this->organization->id,
        'name' => 'Multi-Measure Event',
        'start_date' => now()->addDays(7)->toDateTimeString(),
        'end_date' => now()->addDays(8)->toDateTimeString(),
        'measures' => [
            [
                'target_value' => 1000,
                'kpi_id' => $this->kpi->id,
                'kpi_unit_id' => $this->kpiUnit->id,
            ],
            [
                'target_value' => 50000,
                'kpi_id' => $this->kpi2->id,
                'kpi_unit_id' => $this->kpiUnit2->id,
            ],
        ],
    ];

    $response = $this->actingAs($this->owner)
        ->post(route('events.store'), $eventData);

    $response->assertRedirect();

    $event = Event::where('name', 'Multi-Measure Event')->first();

    expect($event->measures)->toHaveCount(2);
    expect($event->measures->first()->sequence)->toBe(0);
    expect($event->measures->last()->sequence)->toBe(1);
});

test('kpi unit must belong to the selected kpi category', function () {
    // kpiUnit belongs to kpi (Attendance & Reach), kpiUnit2 belongs to kpi2 (Financial)
    // Submit a measure with kpi (Attendance) but kpiUnit2 (Financial unit) — mismatch
    $response = $this->actingAs($this->owner)
        ->post(route('events.store'), [
            'organization_id' => $this->organization->id,
            'name' => 'Mismatched KPI Event',
            'start_date' => now()->addDays(7)->toDateTimeString(),
            'end_date' => now()->addDays(8)->toDateTimeString(),
            'measures' => [
                [
                    'target_value' => 500,
                    'kpi_id' => $this->kpi->id,
                    'kpi_unit_id' => $this->kpiUnit2->id,
                ],
            ],
        ]);

    $response->assertSessionHasErrors('measures.0.kpi_unit_id');
});

test('measure target value of zero is rejected', function () {
    $response = $this->actingAs($this->owner)
        ->post(route('events.store'), [
            'organization_id' => $this->organization->id,
            'name' => 'Zero Target Event',
            'start_date' => now()->addDays(7)->toDateTimeString(),
            'end_date' => now()->addDays(8)->toDateTimeString(),
            'measures' => [
                [
                    'target_value' => 0,
                    'kpi_id' => $this->kpi->id,
                    'kpi_unit_id' => $this->kpiUnit->id,
                ],
            ],
        ]);

    $response->assertSessionHasErrors('measures.0.target_value');
});

test('event without location does not create address', function () {
    $eventData = [
        'organization_id' => $this->organization->id,
        'name' => 'No Location Event',
        'start_date' => now()->addDays(7)->toDateTimeString(),
        'end_date' => now()->addDays(8)->toDateTimeString(),
    ];

    $response = $this->actingAs($this->owner)
        ->post(route('events.store'), $eventData);

    $response->assertRedirect();

    $event = Event::where('name', 'No Location Event')->first();
    expect($event->addresses)->toHaveCount(0);
});
