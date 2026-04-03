<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventRequest;
use App\Models\Event;
use App\Models\Kpi;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    /**
     * Display all events across all user's organizations.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $sort = $request->get('sort', 'updated_at');

        // Build query for events from ALL user's organizations
        $query = Event::query()
            ->whereIn('organization_id', $user->organizations()->pluck('organizations.id'))
            ->with('organization:id,name,slug');

        // Apply sorting
        match ($sort) {
            'created_at' => $query->orderBy('created_at', 'desc'),
            'name_asc' => $query->orderBy('name', 'asc'),
            'name_desc' => $query->orderBy('name', 'desc'),
            default => $query->orderBy('updated_at', 'desc'),
        };

        $events = $query->paginate(20)->through(fn ($event) => [
            'id' => $event->id,
            'name' => $event->name,
            'slug' => $event->slug,
            'description' => $event->description,
            'start_date' => $event->start_date?->toISOString(),
            'end_date' => $event->end_date?->toISOString(),
            'venue' => $event->venue,
            'status' => $event->status,
            'is_public' => $event->is_public,
            'attendees' => $event->attendees,
            'cover_image' => $event->cover_image,
            'organization_id' => $event->organization_id,
            'organization_name' => $event->organization->name,
            'organization_slug' => $event->organization->slug,
        ]);

        // Get user's organizations for the create button
        $organizations = $user->organizations()
            ->select('organizations.id', 'organizations.name', 'organizations.slug')
            ->get();

        return Inertia::render('organization/Events', [
            'events' => $events,
            'organizations' => $organizations,
            'kpis' => Inertia::defer(fn () => Kpi::where('is_active', true)
                ->with(['kpiUnits' => fn ($query) => $query->where('is_active', true)->select('id', 'kpi_id', 'name', 'symbol')])
                ->select('id', 'name')
                ->get()),
            'currentSort' => $sort,
        ]);
    }

    /**
     * Display the event organiser dashboard.
     */
    public function show(Request $request, Organization $organization, Event $event): Response
    {
        $event->load(['members.user', 'members.team', 'addresses', 'organization.contactLinks']);

        // Get unique teams from event members
        $teams = $event->members
            ->filter(fn ($member) => $member->team !== null)
            ->map(fn ($member) => [
                'id' => $member->team->id,
                'name' => $member->team->name,
            ])
            ->unique('id')
            ->values()
            ->all();

        return Inertia::render('organiser/Dashboard', [
            'organization' => [
                'id' => $organization->id,
                'slug' => $organization->slug,
                'name' => $organization->name,
            ],
            'event' => [
                'name' => $event->name,
                'slug' => $event->slug,
                'description' => $event->description,
                'coverImage' => $event->cover_image,
                'startDate' => $event->start_date?->format('d M y'),
                'startTime' => $event->start_date?->format('l, g:i a'),
                'endDate' => $event->end_date?->format('d M y'),
                'endTime' => $event->end_date?->format('l, g:i a'),
                'location' => $event->venue,
                'involvementTypes' => $event->involvement_types ?? [],
                'team' => $event->members
                    ->map(fn ($member) => $member->user?->avatar_path)
                    ->filter()
                    ->values()
                    ->all(),
                'contactLinks' => $event->organization->contactLinks
                    ->map(fn ($link) => [
                        'platform' => $link->platform,
                        'link' => $link->url,
                    ])
                    ->all(),
            ],
            'teams' => $teams,
        ]);
    }

    /**
     * Store a new event.
     */
    public function store(StoreEventRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $user) {
            // Generate unique slug inside transaction to avoid race conditions
            $baseSlug = Str::slug($validated['name']);
            $slug = $baseSlug.'-'.strtolower(Str::random(6));
            $attempts = 0;

            while (Event::where('slug', $slug)->exists()) {
                if (++$attempts >= 10) {
                    throw new \RuntimeException('Unable to generate a unique event slug.');
                }
                $slug = $baseSlug.'-'.strtolower(Str::random(6));
            }

            $location = $validated['location'] ?? null;

            $event = Event::create([
                'organization_id' => $validated['organization_id'],
                'name' => $validated['name'],
                'slug' => $slug,
                'description' => $validated['description'] ?? null,
                'language' => $validated['language'] ?? null,
                'involvement_types' => $validated['involvement_types'] ?? null,
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'venue' => $location['address'] ?? null,
                'venue_type' => $validated['venue_type'] ?? null,
                'capacity' => $validated['capacity'] ?? null,
                'location_details' => $validated['location_details'] ?? null,
                'status' => 'ongoing',
                'created_by' => $user->id,
            ]);

            // Create EventAddress if location coordinates provided
            if ($location && ! empty($location['latitude']) && ! empty($location['longitude'])) {
                $event->addresses()->create([
                    'latitude' => $location['latitude'],
                    'longitude' => $location['longitude'],
                    'gmap_url' => 'https://www.google.com/maps?q='.$location['latitude'].','.$location['longitude'],
                    'is_primary' => true,
                    'sequence' => 0,
                ]);
            }

            // Create EventMeasure records
            $measures = $validated['measures'] ?? [];
            foreach ($measures as $index => $measure) {
                $event->measures()->create([
                    'kpi_id' => $measure['kpi_id'],
                    'kpi_unit_id' => $measure['kpi_unit_id'],
                    'target_value' => $measure['target_value'],
                    'sequence' => $index,
                    'created_by' => $user->id,
                    'is_active' => true,
                ]);
            }
        });

        return redirect()->back()->with('success', 'Event created successfully!');
    }
}
