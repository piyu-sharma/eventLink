<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventMember;
use App\Models\EventTask;
use App\Models\EventTaskAssignment;
use App\Models\Organization;
use App\Models\Stage;
use App\Models\TaskCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ApproverController extends Controller
{
    /**
     * Display the approver dashboard.
     */
    public function dashboard(Organization $organization): Response
    {
        $user = auth()->user();
        $currentApprover = $organization->currentApprover;

        // Get all events for this organization
        $events = $organization->events()
            ->with(['members.user', 'members.team'])
            ->get();

        // Get all teams
        $teams = $organization->teams()
            ->where('is_active', true)
            ->with(['members'])
            ->get();

        return Inertia::render('organiser/ApproverDashboard', [
            'organization' => [
                'id' => $organization->id,
                'slug' => $organization->slug,
                'name' => $organization->name,
                'logo_url' => $organization->logo_url,
            ],
            'approver' => $currentApprover ? [
                'id' => $currentApprover->id,
                'name' => $currentApprover->full_name,
                'email' => $currentApprover->email,
                'avatar' => $currentApprover->profile_photo_url,
            ] : null,
            'teams' => $teams->map(fn ($team) => [
                'id' => $team->id,
                'name' => $team->name,
                'description' => $team->description,
                'is_core_team' => $team->is_core_team,
                'members_count' => $team->members->count(),
            ]),
            'events' => $events->map(fn ($event) => [
                'id' => $event->id,
                'name' => $event->name,
                'slug' => $event->slug,
                'status' => $event->status,
                'start_date' => $event->start_date?->format('d M Y'),
                'end_date' => $event->end_date?->format('d M Y'),
            ]),
        ]);
    }

    /**
     * Get all tasks for the approver to review.
     */
    public function getTasks(Organization $organization): JsonResponse
    {
        // Get all events for this organization
        $eventIds = $organization->events()->pluck('id');

        // Get all tasks from these events
        $tasks = EventTask::whereIn('event_id', $eventIds)
            ->with([
                'event',
                'stage',
                'category',
                'team',
                'owner.eventMembers.team',
                'assignments.user.eventMembers.team',
                'folders.documents',
                'comments',
            ])
            ->orderBy('created_at', 'desc')
            ->get();

        $formattedTasks = $tasks->map(function ($task) {
            $teamName = null;
            $teamId = null;

            // Get team directly from task (preferred)
            if ($task->team) {
                $teamName = $task->team->name;
                $teamId = $task->team->id;
            }
            // Fallback: Get team from owner's event member
            elseif ($task->owner) {
                $eventMember = $task->owner->eventMembers
                    ->where('event_id', $task->event_id)
                    ->first();

                if ($eventMember && $eventMember->team) {
                    $teamName = $eventMember->team->name;
                    $teamId = $eventMember->team->id;
                }
            }

            // Get all assigned members
            $assignedMembers = $task->assignments->map(function ($assignment) use ($task) {
                $eventMember = $assignment->user->eventMembers
                    ->where('event_id', $task->event_id)
                    ->first();

                return [
                    'id' => $assignment->user->id,
                    'name' => $assignment->user->display_name ?? $assignment->user->full_name ?? $assignment->user->email,
                    'avatar' => $assignment->user->avatar_path,
                    'team' => $eventMember?->team?->name,
                    'team_id' => $eventMember?->team?->id,
                ];
            });

            // Build owners array (owner + assigned members)
            $owners = [];
            if ($task->owner) {
                $owners[] = [
                    'id' => $task->owner->id,
                    'name' => $task->owner->display_name ?? $task->owner->full_name ?? $task->owner->email,
                    'avatar' => $task->owner->avatar_path,
                ];
            }
            foreach ($assignedMembers as $member) {
                // Avoid duplicates
                if (!collect($owners)->contains('id', $member['id'])) {
                    $owners[] = [
                        'id' => $member['id'],
                        'name' => $member['name'],
                        'avatar' => $member['avatar'],
                    ];
                }
            }

            // Format due date
            $dueDate = 'No due date';
            if ($task->plan_end_date) {
                $now = now();
                $endDate = $task->plan_end_date;

                if ($endDate->isToday()) {
                    $dueDate = 'Today';
                } elseif ($endDate->isYesterday()) {
                    $dueDate = 'Yesterday';
                } elseif ($endDate->isTomorrow()) {
                    $dueDate = 'Tomorrow';
                } elseif ($endDate->diffInDays($now, false) <= 7 && $endDate->isFuture()) {
                    $dueDate = $endDate->format('j F');
                } else {
                    $dueDate = $endDate->format('d/m/Y');
                }
            }

            return [
                'id' => $task->id,
                'title' => $task->title,
                'description' => $task->description,
                'status' => $task->status,
                'priority' => $task->priority,
                'stage' => $task->stage?->name,
                'category' => $task->category?->name,
                'event_name' => $task->event->name,
                'event_slug' => $task->event->slug,
                'dueDate' => $dueDate,
                'owner' => $task->owner ? [
                    'id' => $task->owner->id,
                    'name' => $task->owner->display_name ?? $task->owner->full_name ?? $task->owner->email,
                    'avatar' => $task->owner->avatar_path,
                ] : null,
                'owners' => $owners,
                'assigned_members' => $assignedMembers,
                'team_id' => $teamId,
                'team_name' => $teamName,
                'fileCount' => $task->folders->sum(fn($folder) => $folder->documents->count()),
                'commentCount' => $task->comments->count(),
                'plan_end_date' => $task->plan_end_date?->toISOString(),
                'created_at' => $task->created_at->toISOString(),
            ];
        });

        return response()->json([
            'tasks' => $formattedTasks,
        ]);
    }

    /**
     * Get form data for creating a new task (for approvers).
     */
    public function getFormData(Organization $organization): JsonResponse
    {
        // Get all active teams from organization
        $teams = $organization->teams()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'description', 'is_core_team'])
            ->map(function ($team) {
                return [
                    'id' => $team->id,
                    'name' => $team->name,
                    'description' => $team->description,
                    'is_core_team' => $team->is_core_team,
                ];
            });

        // Get all active stages
        $stages = Stage::where('is_active', true)
            ->orderBy('sequence')
            ->get(['id', 'name', 'color']);

        // Get all active categories
        $categories = TaskCategory::where('is_active', true)
            ->orderBy('sequence')
            ->get(['id', 'name', 'color', 'icon']);

        return response()->json([
            'teams' => $teams,
            'stages' => $stages,
            'categories' => $categories,
        ]);
    }

    /**
     * Get members for a specific team.
     */
    public function getTeamMembers(Organization $organization, $teamId): JsonResponse
    {
        $team = $organization->teams()->findOrFail($teamId);

        // Get all users who are members of this team
        // belongsToMany returns User models directly, not pivot models
        $members = $team->members()
            ->wherePivot('is_active', true)
            ->select('users.id', 'users.full_name', 'users.display_name', 'users.nick_name', 'users.email')
            ->get()
            ->map(function ($user) use ($team) {
                $name = $user->display_name
                    ?? $user->full_name
                    ?? $user->nick_name
                    ?? $user->email;

                return [
                    'id' => $user->id,
                    'name' => $name,
                    'email' => $user->email,
                    'team' => $team->name,
                    'team_id' => $team->id,
                ];
            })
            ->values();

        \Log::info('Team members loaded', [
            'team_id' => $teamId,
            'team_name' => $team->name,
            'members_count' => $members->count(),
        ]);

        return response()->json([
            'members' => $members,
        ]);
    }

    /**
     * Store a new task created by an approver.
     */
    public function storeTask(Request $request, Organization $organization): JsonResponse
    {
        $validated = $request->validate([
            'stage_id' => 'required|exists:stages,id',
            'team_id' => 'required|exists:teams,id',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'assigned_to' => 'required|array|min:1',
            'assigned_to.*' => 'exists:users,id',
            'task_category_id' => 'nullable|exists:task_categories,id',
            'task_category_name' => 'nullable|string|max:255',
            'priority' => 'required|in:low,medium,high,urgent',
            'plan_end_date' => 'nullable|date',
        ]);

        // Get the first active event from the organization as default
        $event = $organization->events()->where('status', '!=', 'completed')->orderBy('start_date', 'desc')->first();

        if (!$event) {
            return response()->json([
                'success' => false,
                'message' => 'No active event found. Please create an event first.',
            ], 422);
        }

        $validated['event_id'] = $event->id;

        // Handle milestone category - create if doesn't exist
        $categoryId = $validated['task_category_id'] ?? null;

        if (!$categoryId && !empty($validated['task_category_name'])) {
            // User typed a new category name - create it
            $category = TaskCategory::firstOrCreate(
                ['name' => $validated['task_category_name']],
                [
                    'description' => 'User-created category',
                    'is_active' => true,
                    'sequence' => TaskCategory::max('sequence') + 1,
                ]
            );
            $categoryId = $category->id;

            \Log::info('Created new task category', [
                'id' => $category->id,
                'name' => $category->name,
                'was_existing' => $category->wasRecentlyCreated === false,
            ]);
        }

        // Get assigned users (required)
        $assignedUsers = $validated['assigned_to'];

        // Set owner_id to first assigned user
        $ownerId = $assignedUsers[0];

        $task = EventTask::create([
            'event_id' => $validated['event_id'],
            'stage_id' => $validated['stage_id'],
            'task_category_id' => $categoryId,
            'team_id' => $validated['team_id'],
            'owner_id' => $ownerId,
            'title' => $validated['title'],
            'description' => $validated['description'],
            'priority' => $validated['priority'],
            'plan_end_date' => $validated['plan_end_date'] ?? null,
            'status' => 'pending',
        ]);

        // Create task assignments for all assigned users
        $currentUserId = $request->user()->id;
        foreach ($assignedUsers as $userId) {
            EventTaskAssignment::create([
                'event_task_id' => $task->id,
                'user_id' => $userId,
                'assigned_by' => $currentUserId,
                'is_active' => true,
                'assigned_at' => now(),
            ]);
        }

        // Load relationships including team
        $task->load(['stage', 'category', 'team', 'owner', 'assignments.user', 'event']);

        // Get all assigned users with their details
        $assignedMembers = $task->assignments->map(function ($assignment) use ($task) {
            $eventMember = EventMember::where('event_id', $task->event_id)
                ->where('user_id', $assignment->user_id)
                ->with('team:id,name')
                ->first();

            return [
                'id' => $assignment->user->id,
                'name' => $assignment->user->display_name ?? $assignment->user->full_name ?? $assignment->user->email,
                'avatar' => $assignment->user->avatar_path,
                'team' => $eventMember?->team?->name,
                'team_id' => $eventMember?->team?->id,
            ];
        });

        return response()->json([
            'success' => true,
            'task' => [
                'id' => $task->id,
                'title' => $task->title,
                'description' => $task->description,
                'status' => $task->status,
                'priority' => $task->priority,
                'stage' => $task->stage?->name,
                'category' => $task->category?->name,
                'event_name' => $task->event->name,
                'event_slug' => $task->event->slug,
                'owner' => $task->owner ? [
                    'id' => $task->owner->id,
                    'name' => $task->owner->display_name ?? $task->owner->full_name ?? $task->owner->email,
                    'avatar' => $task->owner->avatar_path,
                ] : null,
                'assigned_members' => $assignedMembers,
                'team_id' => $task->team?->id,
                'team_name' => $task->team?->name,
                'plan_end_date' => $task->plan_end_date?->toISOString(),
                'created_at' => $task->created_at->toISOString(),
            ],
        ], 201);
    }
}
