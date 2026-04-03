<?php

namespace App\Http\Controllers;

use App\Enums\OrganizationPermission;
use App\Http\Requests\InviteAdminRequest;
use App\Http\Requests\InviteCoOwnerRequest;
use App\Http\Requests\InviteOrganizationMembersRequest;
use App\Http\Requests\StoreOrganizationRequest;
use App\Mail\AdminInvitationMail;
use App\Mail\CoOwnerInvitationMail;
use App\Mail\OrganizationMemberInvitationMail;
use App\Models\Event;
use App\Models\Kpi;
use App\Models\Organization;
use App\Models\OrganizationAuthorization;
use App\Models\OrganizationInvitation;
use App\Models\TeamUser;
use App\Models\User;
use App\Services\MetricsService;
use App\Services\OrganizationPermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OrganizationController extends Controller
{
    /**
     * Display the organization selection/creation page.
     */
    public function index(): Response
    {
        $user = request()->user();

        // Get user's organizations with member and event counts
        $organizations = $user->organizations()
            ->withCount(['users', 'events'])
            ->withPivot('role', 'last_accessed_at')
            ->orderBy('organization_user.created_at', 'desc')
            ->get()
            ->map(fn ($org) => [
                'id' => $org->id,
                'name' => $org->name,
                'slug' => $org->slug,
                'description' => $org->description,
                'logo_url' => $org->logo_url,
                'teams_count' => 0, // Placeholder until teams feature is implemented
                'members_count' => $org->users_count,
                'events_count' => $org->events_count,
                'role' => $org->pivot->role,
                'created_at' => $org->created_at,
                'last_accessed_at' => $org->pivot->last_accessed_at,
            ]);

        return Inertia::render('organization/Index', [
            'organizations' => $organizations,
        ]);
    }

    /**
     * Store a new organization.
     */
    public function store(StoreOrganizationRequest $request): RedirectResponse
    {
        $user = $request->user();

        // Generate unique slug
        $slug = $this->generateUniqueSlug();

        // Create the organization
        $organization = Organization::create([
            'name' => $request->validated('name'),
            'organization_type' => $request->validated('organization_type'),
            'slug' => $slug,
            'description' => $request->validated('description'),
            'logo_url' => $request->validated('logo_url'),
        ]);

        // Attach the user as owner
        $organization->users()->attach($user->id, ['role' => 'owner']);

        // Create core team and add owner as member
        $coreTeam = $organization->teams()->create([
            'name' => 'Core Team',
            'description' => 'Core team members',
            'is_core_team' => true,
        ]);

        TeamUser::create([
            'team_id' => $coreTeam->id,
            'user_id' => $user->id,
            'role' => 'owner',
            'joined_at' => now(),
        ]);

        // Set as active organization
        $user->update(['active_organization_id' => $organization->id]);

        // Track organization creation
        MetricsService::increment('organization.created', ['type' => $request->validated('organization_type')]);

        return redirect()->route('organizations.index')->with('success', 'Organisation created successfully!');
    }

    /**
     * Set the active organization for the user.
     */
    public function setActive(Organization $organization): RedirectResponse
    {
        $user = request()->user();

        // Verify user belongs to this organization
        if (! $user->organizations()->where('organization_id', $organization->id)->exists()) {
            return redirect()->back()->with('error', 'You do not belong to this organization.');
        }

        // Update last_accessed_at on pivot
        $user->organizations()->updateExistingPivot($organization->id, [
            'last_accessed_at' => now(),
        ]);

        // Set as active organization
        $user->update(['active_organization_id' => $organization->id]);

        return redirect()->route('org.manage', $organization)->with('success', "Switched to {$organization->name}");
    }

    /**
     * Delete an organization.
     */
    public function destroy(Organization $organization): RedirectResponse
    {
        $user = request()->user();

        // Verify user is owner of this organization
        $userRole = $user->organizations()
            ->where('organization_id', $organization->id)
            ->first()
            ?->pivot
            ?->role;

        if ($userRole !== 'owner') {
            return redirect()->back()->with('error', 'Only organization owners can delete an organization.');
        }

        // If this is the user's active organization, clear it
        if ($user->active_organization_id === $organization->id) {
            $user->update(['active_organization_id' => null]);
        }

        // Delete the organization (this will cascade to related records via foreign keys)
        $organization->delete();

        // Track organization deletion
        MetricsService::increment('organization.deleted');

        return redirect()->route('organizations.index')->with('success', 'Organisation deleted successfully.');
    }

    /**
     * Display the organization dashboard.
     */
    public function dashboard(Organization $organization): Response
    {
        $organization->load(['events' => fn ($q) => $q->latest()->limit(5)]);

        return Inertia::render('organization/Dashboard', [
            'organization' => [
                'id' => $organization->id,
                'name' => $organization->name,
                'slug' => $organization->slug,
                'description' => $organization->description,
                'logo_url' => $organization->logo_url,
            ],
            'recentEvents' => $organization->events->map(fn ($event) => [
                'id' => $event->id,
                'name' => $event->name,
                'slug' => $event->slug,
                'start_date' => $event->start_date?->toISOString(),
                'status' => $event->status,
            ]),
        ]);
    }

    /**
     * Display the organization events page.
     */
    public function events(Request $request, Organization $organization): Response
    {
        $sort = $request->get('sort', 'updated_at');

        $query = $organization->events()->with('organization:id,name,slug');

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

        return Inertia::render('organization/Events', [
            'organization' => [
                'id' => $organization->id,
                'name' => $organization->name,
                'slug' => $organization->slug,
            ],
            'events' => $events,
            'organizations' => [
                (object) ['id' => $organization->id, 'name' => $organization->name, 'slug' => $organization->slug],
            ],
            'kpis' => Inertia::defer(fn () => Kpi::where('is_active', true)
                ->with(['kpiUnits' => fn ($q) => $q->where('is_active', true)->select('id', 'kpi_id', 'name', 'symbol')])
                ->select('id', 'name')
                ->get()),
            'currentSort' => $sort,
        ]);
    }

    /**
     * Display the organization management page (accessible to all members).
     */
    public function manage(Request $request, Organization $organization): Response
    {
        $user = $request->user();
        $userRole = $user->organizations()
            ->where('organization_id', $organization->id)
            ->first()
            ?->pivot
            ?->role;

        $canManage = in_array($userRole, ['owner', 'co_owner', 'admin']);

        // Render the manage page with team data
        return $this->renderManagePage($request, $organization, $canManage);
    }

    /**
     * Send a co-owner invitation to an email address.
     */
    public function inviteCoOwner(InviteCoOwnerRequest $request, Organization $organization): RedirectResponse
    {
        $user = $request->user();

        // Create invitation with unique token
        $invitation = OrganizationInvitation::create([
            'organization_id' => $organization->id,
            'invited_by' => $user->id,
            'email' => $request->validated('email'),
            'role' => 'co_owner',
            'token' => Str::uuid()->toString(),
            'expires_at' => now()->addDays(7),
        ]);

        // Generate signed acceptance URL
        $acceptUrl = URL::temporarySignedRoute(
            'invitations.accept',
            $invitation->expires_at,
            ['token' => $invitation->token]
        );

        // Send invitation email
        Mail::to($invitation->email)->send(
            new CoOwnerInvitationMail($invitation, $organization, $acceptUrl)
        );

        // Track co-owner invitation
        MetricsService::increment('organization.coowner_invited');

        return redirect()->back()->with('success', 'Invitation sent successfully!');
    }

    /**
     * Send an admin invitation to an email address.
     */
    public function inviteAdmin(InviteAdminRequest $request, Organization $organization): RedirectResponse
    {
        $user = $request->user();

        // Create invitation with unique token and permissions
        $invitation = OrganizationInvitation::create([
            'organization_id' => $organization->id,
            'invited_by' => $user->id,
            'email' => $request->validated('email'),
            'role' => 'admin',
            'permissions' => $request->getPermissions(),
            'token' => Str::uuid()->toString(),
            'expires_at' => now()->addDays(7),
        ]);

        // Generate signed acceptance URL
        $acceptUrl = URL::temporarySignedRoute(
            'invitations.accept',
            $invitation->expires_at,
            ['token' => $invitation->token]
        );

        // Send invitation email
        Mail::to($invitation->email)->send(
            new AdminInvitationMail($invitation, $organization, $acceptUrl)
        );

        // Track admin invitation
        MetricsService::increment('organization.admin_invited');

        return redirect()->back()->with('success', 'Admin invitation sent successfully!');
    }

    /**
     * Send member invitations to email addresses.
     */
    public function inviteMembers(InviteOrganizationMembersRequest $request, Organization $organization): RedirectResponse
    {
        $invitationsSent = 0;

        DB::transaction(function () use ($request, $organization, &$invitationsSent) {
            foreach ($request->validated('emails', []) as $email) {
                $invitation = OrganizationInvitation::create([
                    'organization_id' => $organization->id,
                    'invited_by' => auth()->id(),
                    'email' => $email,
                    'role' => 'member',
                    'team_id' => null,
                    'token' => Str::uuid()->toString(),
                    'expires_at' => now()->addDays(7),
                ]);

                $acceptUrl = URL::temporarySignedRoute(
                    'invitations.accept',
                    now()->addDays(7),
                    ['token' => $invitation->token]
                );

                Mail::to($email)->queue(new OrganizationMemberInvitationMail($invitation, $organization, $acceptUrl));
                $invitationsSent++;
            }
        });

        $plural = $invitationsSent === 1 ? 'invitation' : 'invitations';

        // Track member invitations
        if ($invitationsSent > 0) {
            MetricsService::increment('organization.members_invited', ['count' => (string) $invitationsSent]);
        }

        return redirect()->back()->with('success', "{$invitationsSent} {$plural} sent!");
    }

    /**
     * Accept an organization invitation.
     */
    public function acceptInvitation(Request $request, string $token): RedirectResponse
    {
        // Find the invitation
        $invitation = OrganizationInvitation::where('token', $token)->first();

        if (! $invitation) {
            return redirect()->route('organizations.index')
                ->with('error', 'This invitation link is invalid.');
        }

        // Check if invitation has expired
        if ($invitation->isExpired()) {
            return redirect()->route('organizations.index')
                ->with('error', 'This invitation has expired.');
        }

        // Check if invitation was already accepted
        if ($invitation->accepted_at) {
            return redirect()->route('organizations.index')
                ->with('error', 'This invitation has already been accepted.');
        }

        $user = $request->user();

        // If user is not logged in, redirect to login with return URL
        if (! $user) {
            return redirect()->route('login', [
                'redirect' => $request->fullUrl(),
            ])->with('info', 'Please log in to accept the invitation.');
        }

        // Check if the authenticated user's email matches the invitation email
        if ($user->email !== $invitation->email) {
            return redirect()->route('organizations.index')
                ->with('error', 'This invitation was sent to a different email address.');
        }

        // Accept the invitation
        $invitation->accept($user);

        // Track invitation acceptance
        MetricsService::increment('organization.invitation_accepted', ['role' => $invitation->role]);

        // Set as active organization
        $user->update(['active_organization_id' => $invitation->organization_id]);

        // Format role name for display
        $roleDisplay = match ($invitation->role) {
            'co_owner' => 'co-owner',
            'admin' => 'admin',
            default => 'member',
        };

        return redirect()->route('org.manage', $invitation->organization)
            ->with('success', "Welcome! You're now {$this->getArticle($roleDisplay)} {$roleDisplay} of {$invitation->organization->name}.");
    }

    /**
     * Format a user as a member array.
     *
     * @return array{id: int, name: string, title: string|null, avatar: string|null}|null
     */
    private function formatMember($user): ?array
    {
        if (! $user) {
            return null;
        }

        return [
            'id' => $user->id,
            'name' => $user->full_name,
            'title' => $user->job_title,
            'avatar' => $user->avatarPath,
        ];
    }

    /**
     * Format a user as a team member array (uses pivot role).
     *
     * @return array{id: int, name: string, title: string|null, avatar: string|null}
     */
    private function formatTeamMember($user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->full_name,
            'title' => $user->pivot->role ?? $user->job_title,
            'avatar' => $user->avatarPath,
        ];
    }

    /**
     * Generate a unique random slug for the organization.
     */
    private function generateUniqueSlug(): string
    {
        do {
            $slug = strtolower(Str::random(8));
        } while (Organization::where('slug', $slug)->exists());

        return $slug;
    }

    /**
     * Render the manage page with team data.
     */
    private function renderManagePage(Request $request, Organization $organization, bool $canManage): Response
    {
        // Load only management roles with constrained fields
        $organization->load([
            'owner:id,full_name,avatar_path',
            'coOwner:id,full_name,avatar_path',
            'admins:id,full_name,avatar_path',
            'members:id,full_name,avatar_path',
        ]);

        // Load teams with constrained active members only, pending invitations count, and authorizations
        $teams = $organization->teams()
            ->with([
                'members' => fn ($q) => $q
                    ->wherePivot('is_active', true)
                    ->select('users.id', 'users.full_name', 'users.avatar_path'),
                'authorizations' => fn ($q) => $q->select('id', 'team_id', 'authorization_id', 'permission_level'),
            ])
            ->withCount(['invitations as pending_invitations_count' => fn ($q) => $q->pending()])
            ->get();

        // Get available authorizations for module access
        $authorizations = OrganizationAuthorization::query()
            ->where('is_active', true)
            ->orderBy('sequence')
            ->get()
            ->map(fn ($auth) => [
                'id' => $auth->id,
                'code' => $auth->code,
                'name' => $auth->name,
                'description' => $auth->description,
            ]);

        // Get all organization members with their team assignments for the invite modal
        $organizationMembers = $organization->users()
            ->select('users.id', 'users.full_name', 'users.email', 'users.avatar_path')
            ->with([
                'currentPosition:id,user_id,job_title',
                'teams' => fn ($q) => $q->where('organization_id', $organization->id)->select('teams.id'),
            ])
            ->withPivot('role')
            ->get()
            ->map(fn ($user) => [
                'id' => $user->id,
                'name' => $user->full_name,
                'email' => $user->email,
                'avatar' => $user->avatarPath,
                'title' => $user->currentPosition?->job_title,
                'role' => $user->pivot->role,
                'teamIds' => $user->teams->pluck('id')->toArray(),
            ]);

        $user = $request->user();

        return Inertia::render('organization/Manage', [
            'organization' => [
                'id' => $organization->id,
                'name' => $organization->name,
                'slug' => $organization->slug,
            ],
            'canManage' => $canManage,
            'management' => [
                'owner' => $this->formatMember($organization->owner->first()),
                'coOwner' => $this->formatMember($organization->coOwner->first()),
                'admins' => $organization->admins->map(fn ($user) => $this->formatMember($user))->values(),
            ],
            'teams' => $teams->map(fn ($team) => [
                'id' => $team->id,
                'name' => $team->name,
                'description' => $team->description,
                'is_core_team' => $team->is_core_team,
                'members' => $team->members->map(fn ($member) => $this->formatTeamMember($member))->values(),
                'pending_invitations_count' => $team->pending_invitations_count ?? 0,
                'authorizations' => $team->authorizations->map(fn ($auth) => [
                    'authorization_id' => $auth->authorization_id,
                    'permission_level' => $auth->permission_level,
                ])->values(),
                'can' => [
                    'update' => $user->can('update', [$team, $organization]),
                ],
            ])->values(),
            'members' => $organization->members->map(fn ($user) => $this->formatMember($user))->values(),
            'authorizations' => $authorizations,
            'organizationMembers' => $organizationMembers,
        ]);
    }

    /**
     * Get the appropriate article (a/an) for a word.
     */
    private function getArticle(string $word): string
    {
        return in_array(strtolower($word[0]), ['a', 'e', 'i', 'o', 'u']) ? 'an' : 'a';
    }

    /**
     * Get a member's profile for the contact card modal.
     */
    public function getMemberProfile(Organization $organization, User $user): JsonResponse
    {
        // Verify user belongs to this organization
        if (! $organization->users()->where('user_id', $user->id)->exists()) {
            abort(404);
        }

        // Load relationships and count connections in optimized queries
        $user->load(['contactLinks', 'roles', 'currentPosition']);
        $user->loadCount('connections');

        // Pre-compute events count with a single query instead of computed attribute
        $eventsCount = Event::whereIn(
            'organization_id',
            $user->organizations()->select('organizations.id')
        )->count();

        return response()->json([
            'full_name' => $user->full_name,
            'display_name' => $user->display_name,
            'avatar_path' => $user->avatarPath,
            'job_title' => $user->currentPosition?->job_title,
            'organization' => $user->currentPosition?->organization,
            'based_location' => $user->currentPosition?->based_location,
            'events_count' => $eventsCount,
            'connections_count' => $user->connections_count,
            'roles' => $user->roles->map(fn ($r) => [
                'name' => $r->name,
                'requires_verification' => $r->requires_verification,
            ]),
            'contact_links' => $user->contactLinks->map(fn ($l) => [
                'platform' => $l->platform,
                'url' => $l->url,
            ]),
            'card_variant' => $user->card_variant ?? 1,
            'card_color' => $user->card_color,
        ]);
    }

    /**
     * Get a member's permissions for editing.
     */
    public function getMemberPermissions(Organization $organization, User $member): JsonResponse
    {
        $currentUser = request()->user();

        // Check if current user can manage permissions
        if (! OrganizationPermissionService::canManagePermissions($currentUser, $organization)) {
            abort(403, 'You do not have permission to manage member permissions.');
        }

        // Verify member belongs to this organization
        $memberData = $organization->users()->where('users.id', $member->id)->first();
        if (! $memberData) {
            abort(404);
        }

        $memberRole = $memberData->pivot->role;

        // Only admins can have their permissions edited
        if ($memberRole !== 'admin') {
            abort(400, 'Only admin permissions can be edited.');
        }

        // Get current permissions with status
        $permissions = OrganizationPermissionService::getPermissionsWithStatus($member, $organization);

        return response()->json([
            'member' => [
                'id' => $member->id,
                'name' => $member->full_name,
                'email' => $member->email,
                'avatar' => $member->avatarPath,
                'role' => $memberRole,
            ],
            'permissions' => $permissions,
        ]);
    }

    /**
     * Update a member's permissions.
     */
    public function updateMemberPermissions(Request $request, Organization $organization, User $member): RedirectResponse
    {
        $currentUser = $request->user();

        // Check if current user can manage permissions
        if (! OrganizationPermissionService::canManagePermissions($currentUser, $organization)) {
            abort(403, 'You do not have permission to manage member permissions.');
        }

        // Verify member belongs to this organization and is an admin
        $memberData = $organization->users()->where('users.id', $member->id)->first();
        if (! $memberData) {
            abort(404);
        }

        if ($memberData->pivot->role !== 'admin') {
            abort(400, 'Only admin permissions can be edited.');
        }

        // Validate permissions
        $validPermissions = array_map(
            fn ($p) => $p->value,
            OrganizationPermission::adminAssignablePermissions()
        );

        $validated = $request->validate([
            'permissions' => ['array'],
            'permissions.*' => ['string', Rule::in($validPermissions)],
        ]);

        // Sync permissions
        OrganizationPermissionService::syncPermissions(
            $member,
            $organization,
            $validated['permissions'] ?? [],
            $currentUser
        );

        return redirect()->back()->with('success', 'Permissions updated successfully!');
    }
}
