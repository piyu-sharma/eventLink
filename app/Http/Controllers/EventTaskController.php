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

class EventTaskController extends Controller
{
    public function index(Organization $organization, Event $event): JsonResponse
    {
        $tasks = EventTask::where('event_id', $event->id)
            ->with([
                'stage',
                'category',
                'team',
                'owner.eventMembers' => function ($query) use ($event) {
                    $query->where('event_id', $event->id)->with('team');
                },
                'assignments.user.eventMembers' => function ($query) use ($event) {
                    $query->where('event_id', $event->id)->with('team');
                },
            ])
            ->orderBy('created_at', 'desc')
            ->get();

        // Group tasks by team
        $tasksByTeam = $tasks->map(function ($task) use ($event) {
            $teamName = null;
            $teamId = null;

            // FIRST: Get team directly from task (preferred)
            if ($task->team) {
                $teamName = $task->team->name;
                $teamId = $task->team->id;
            }
            // SECOND: Fallback to owner's event member team
            elseif ($task->owner) {
                $eventMember = $task->owner->eventMembers
                    ->where('event_id', $event->id)
                    ->first();

                if ($eventMember && $eventMember->team) {
                    $teamName = $eventMember->team->name;
                    $teamId = $eventMember->team->id;
                }
            }

            // Get all assigned members
            $assignedMembers = $task->assignments->map(function ($assignment) use ($event) {
                $eventMember = $assignment->user->eventMembers
                    ->where('event_id', $event->id)
                    ->first();

                return [
                    'id' => $assignment->user->id,
                    'name' => $assignment->user->display_name ?? $assignment->user->full_name ?? $assignment->user->email,
                    'avatar' => $assignment->user->avatar_path,
                    'team' => $eventMember?->team?->name,
                    'team_id' => $eventMember?->team?->id,
                ];
            });

            return [
                'id' => $task->id,
                'title' => $task->title,
                'description' => $task->description,
                'status' => $task->status,
                'priority' => $task->priority,
                'stage' => $task->stage?->name,
                'category' => $task->category?->name,
                'owner' => $task->owner ? [
                    'id' => $task->owner->id,
                    'name' => $task->owner->display_name ?? $task->owner->full_name ?? $task->owner->email,
                    'avatar' => $task->owner->avatar_path,
                ] : null,
                'assigned_members' => $assignedMembers,
                'team_id' => $teamId,
                'team_name' => $teamName,
                'plan_end_date' => $task->plan_end_date?->toISOString(),
                'created_at' => $task->created_at->toISOString(),
            ];
        });

        return response()->json([
            'tasks' => $tasksByTeam,
        ]);
    }

    public function getFormData(Organization $organization, Event $event): JsonResponse
    {
        $stages = Stage::where('is_active', true)
            ->orderBy('sequence')
            ->get(['id', 'name', 'color']);

        // Get unique teams from event members
        $teams = EventMember::where('event_id', $event->id)
            ->where('status', 'active')
            ->whereNotNull('team_id')
            ->with('team:id,name,description')
            ->get()
            ->pluck('team')
            ->filter()
            ->unique('id')
            ->values()
            ->map(function ($team) {
                return [
                    'id' => $team->id,
                    'name' => $team->name,
                    'description' => $team->description,
                ];
            });

        // Debug: Check all event members first
        $allEventMembers = EventMember::where('event_id', $event->id)->get();
        \Log::info('All event members for event ' . $event->id, [
            'count' => $allEventMembers->count(),
            'members' => $allEventMembers->toArray()
        ]);

        // Query with status filter
        $eventMembersQuery = EventMember::where('event_id', $event->id)
            ->where('status', 'active')
            ->with(['user:id,full_name,display_name,nick_name,email', 'team:id,name']);

        $eventMembers = $eventMembersQuery->get();

        \Log::info('Active event members query', [
            'count' => $eventMembers->count(),
            'sql' => $eventMembersQuery->toSql(),
            'bindings' => $eventMembersQuery->getBindings()
        ]);

        $members = $eventMembers->map(function ($member) {
            if (!$member->user) {
                \Log::warning('Event member has no user', ['member_id' => $member->id]);
                return null;
            }

            // Use display_name if available, otherwise full_name, otherwise nick_name, otherwise email
            $name = $member->user->display_name
                ?? $member->user->full_name
                ?? $member->user->nick_name
                ?? $member->user->email;

            return [
                'id' => $member->user_id,
                'name' => $name,
                'email' => $member->user->email,
                'team' => $member->team?->name,
                'team_id' => $member->team_id,
            ];
        })->filter()->values();

        $categories = TaskCategory::where('is_active', true)
            ->orderBy('sequence')
            ->get(['id', 'name', 'color', 'icon']);

        \Log::info('Form data response', [
            'stages' => $stages->count(),
            'teams' => $teams->count(),
            'members' => $members->count(),
            'categories' => $categories->count()
        ]);

        return response()->json([
            'stages' => $stages,
            'teams' => $teams,
            'members' => $members,
            'categories' => $categories,
        ]);
    }

    public function store(Request $request, Organization $organization, Event $event): JsonResponse
    {
        $validated = $request->validate([
            'stage_id' => 'required|exists:stages,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'assigned_to' => 'nullable|array',
            'assigned_to.*' => 'exists:users,id',
            'task_category_id' => 'nullable|exists:task_categories,id',
            'task_category_name' => 'nullable|string|max:255',
            'priority' => 'required|in:low,medium,high,urgent',
            'plan_end_date' => 'nullable|date',
            'status' => 'nullable|in:waiting,doing,revise,approved,done,cancelled',
        ]);

        // Handle milestone category - create if doesn't exist
        $categoryId = $validated['task_category_id'] ?? null;

        if (!$categoryId && ! empty($validated['task_category_name'])) {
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

        // Get assigned users (default to empty array)
        $assignedUsers = $validated['assigned_to'] ?? [];

        // Set owner_id to first assigned user (if any)
        $ownerId = ! empty($assignedUsers) ? $assignedUsers[0] : null;

        // Get team_id from first assigned user's event member
        $teamId = null;
        if ($ownerId) {
            $ownerEventMember = EventMember::where('event_id', $event->id)
                ->where('user_id', $ownerId)
                ->first();
            $teamId = $ownerEventMember?->team_id;
        }

        $task = EventTask::create([
            'event_id' => $event->id,
            'stage_id' => $validated['stage_id'],
            'task_category_id' => $categoryId,
            'team_id' => $teamId,
            'owner_id' => $ownerId,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'priority' => $validated['priority'],
            'plan_end_date' => $validated['plan_end_date'] ?? null,
            'status' => $validated['status'] ?? 'pending',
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

        // Load relationships including all assignments
        $task->load(['stage', 'category', 'team', 'owner', 'assignments.user']);

        // Get all assigned users with their details
        $assignedMembers = $task->assignments->map(function ($assignment) use ($event) {
            $eventMember = EventMember::where('event_id', $event->id)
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

        // Get team information from task's direct team relationship
        $teamInfo = null;
        if ($task->team) {
            $teamInfo = [
                'id' => $task->team->id,
                'name' => $task->team->name,
            ];
        }

        return response()->json([
            'success' => true,
            'task' => $task,
            'assigned_members' => $assignedMembers,
            'team' => $teamInfo,
        ], 201);
    }
}
