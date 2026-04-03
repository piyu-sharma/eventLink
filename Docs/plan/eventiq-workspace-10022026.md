# EventIQ Workspace - Feature Specification

**Date:** 10 February 2026
**Figma Node:** `2278:7785` ("Manage Event Dashboard")
**Status:** Planning (documentation only)
**Route:** `GET /org/{organization:slug}/organiser/event/{event:slug}`

---

## Table of Contents

1. [Overview](#1-overview)
2. [Page Layout & Navigation](#2-page-layout--navigation)
3. [Section 1: Onboarding Stepper](#3-section-1-onboarding-stepper)
4. [Section 2: Event Details Hero](#4-section-2-event-details-hero)
5. [Section 3: Task Tracker](#5-section-3-task-tracker)
6. [Section 4: Team Drive](#6-section-4-team-drive)
7. [Database Infrastructure](#7-database-infrastructure)
8. [Backend Requirements](#8-backend-requirements)
9. [File Inventory](#9-file-inventory)
10. [TypeScript Types](#10-typescript-types)
11. [Key Decisions](#11-key-decisions)

---

## 1. Overview

The EventIQ Workspace is the primary event management page that users see after clicking "Manage Event" on an EventCard. It replaces the old Stakeholder Management UI (announcements, assignments, client approvals, surveys, communities) with a clean 4-section workspace.

**Entry Point:** User clicks "Manage Event" on `EventCard.vue`, which links to `/org/{organization_slug}/organiser/event/{event_slug}`.

**Page Sections:**

1. **Onboarding Stepper** - 4-step guided setup wizard (dismissible)
2. **Event Details Hero** - Cover image + event info panel
3. **Task Tracker** - Paginated task table with filters, statuses, and inline actions
4. **Team Drive** - Folder-based file browser for shared documents

---

## 2. Page Layout & Navigation

### Layout Structure

```
+---+-----------------------------------------------------+
| S |  TopBar (user info, countdown, chat, notifications) |
| i |-----------------------------------------------------|
| d |                                                     |
| e |  [Onboarding Stepper]                               |
| b |                                                     |
| a |  [Event Details Hero]                               |
| r |                                                     |
|   |  [Task Tracker]                                     |
|   |                                                     |
|   |  [Team Drive]                                       |
+---+-----------------------------------------------------+
```

### Sidebar (`Sidebar.vue`)

- **Collapsed width:** 64px (default state)
- **Expanded width:** 256px (overlays content, doesn't push)
- **Background:** `bg-sidebar`
- **Header:** Star icon + event name/date, (This is where you can change the event via a dropdown, if the sidebar is collapsed and you click on it, the sidebar will expand and show the dropdown.)
- **Nav items:** EventIQ, AgendaFlow, WebCore, InsightX (custom SVG icons)
- **Footer:** Settings button
- **Toggle:** Chevron button on right edge, dark overlay when expanded

**Current state:** Uses `mockEvent` hardcoded data. Needs real event data via Inertia shared props.

### TopBar (`TopBar.vue`)

- **Left:** User avatar (44px circle) + "Full Name | Organization Name"
- **Right:** "X days until event starts" countdown + chat button + notifications button
- **Background:** White, padding `px-10 py-3`
- **Chat/notification buttons:** 45px square, rounded-[18px], subtle shadow

**Current state:** Uses hardcoded `userData`. Needs real auth user + event data via Inertia shared props.

### Countdown Calculation

```
daysUntilEvent = Math.ceil((event.start_date - now) / (1000 * 60 * 60 * 24))
```

- Shows "X days until event starts" when future
- Shows "Event in progress" when between start and end dates
- Shows "Event ended" when past end date

---

## 3. Section 1: Onboarding Stepper

### Visual Design (from Figma)

A bordered card (`rounded-[20px]`, subtle background) spanning full width of the content area with:

- **Title:** "Bring your event to success with 4 easy steps" (bold, 16px)
- **Progress bar:** Horizontal line with 4 circle checkpoints, colored green when completed
- **Step descriptions:** 4 columns below progress bar, each with title + description
- **Actions:** "Ignore" text link + "Help me complete Step X!" button (accent style)

### Steps

| #   | ID                 | Title                                  | Description                                                                           |
| --- | ------------------ | -------------------------------------- | ------------------------------------------------------------------------------------- |
| 1   | `invite_teams`     | Invite teams & partners to collab      | Invite your internal team and external organizations to work in this event workspace. |
| 2   | `recruit_crew`     | Recruit & onboard trusted crew         | Find and assign crew based on verified roles, ratings, and event history.             |
| 3   | `generate_website` | Generate event website & agenda        | Create a complete event website and agenda automatically from your event data.        |
| 4   | `setup_ticketing`  | Set up ticketing, SEO, & start selling | Connect your bank account, enable SEO, and open ticket sales directly on your site.   |

### Behavior

- Steps are tracked **per user per event** (via `event_members` table)
- Progress bar fills green up to the current completed step
- Completed steps show a green checkmark circle; incomplete show gray circles
- "Help me complete Step X!" button shows the **next incomplete step** and navigates to the relevant section/page
- "Ignore" dismisses the stepper **permanently** for this user+event combination
- Once all 4 steps are complete, the stepper disappears automatically
- **Persistence:** The stepper state is stored via `onboarding_step` (integer, nullable) and `onboarding_dismissed_at` (timestamp, nullable) columns on the `event_members` table

### Display Logic

```
if (eventMember.onboarding_dismissed_at !== null) → hide stepper
if (all 4 steps complete) → hide stepper
otherwise → show stepper with current progress
```

### Step Navigation Targets

| Step | "Help me complete" navigates to                              |
| ---- | ------------------------------------------------------------ |
| 1    | Organization team management / invite modal                  |
| 2    | Crew recruitment page (future feature - placeholder)         |
| 3    | WebCore event website builder (future feature - placeholder) |
| 4    | Ticketing setup (future feature - placeholder)               |

For steps 2-4 that target future features, the button can be disabled or show a "Coming Soon" tooltip.

---

## 4. Section 2: Event Details Hero

### Visual Design (from Figma)

Two-column layout within a full-width container:

**Left column (~65% width):** Event cover image

- Full-bleed image with `rounded-[20px]` corners
- Fills the entire left space (height matches right panel)
- Falls back to `bg-eventlink` gradient with event name if no cover image

**Right column (~35% width, fixed 510px):** Event info panel

- White background card with `rounded-[20px]` and `shadow-[0px_5px_25px_0px_rgba(0,0,0,0.3)]`
- Split into two vertical sections:

#### Top Half (white background):

- **Header row:** "Event Details" label (gray, 14px) + Edit button (accent color, icon + text)
- **Event name:** 20px font, `font-medium`, `text-neutral-900`
- **Description:** 14px, `text-neutral-600`, `line-clamp-4`
- **Social icons row:** Facebook, LinkedIn, Instagram, X (Twitter), Google, WhatsApp
    - Active: colored gradient SVG icons (28x28px) linking to URLs
    - Inactive: gray SVG icons (no link)
- **Category badges:** e.g., "Conference", "Exhibition" - pill-shaped with `bg-eventlink` gradient, white text

#### Bottom Half (gradient background `bg-eventlink`):

- **Date cards:** Two side-by-side white rounded cards
    - Left: Calendar icon + start date (18px bold) + "Starting [DayOfWeek], [time]" (12px gray)
    - Right: Calendar icon + end date (18px bold) + "Ending [DayOfWeek], [time]" (12px gray)
- **Location row:** Map pin icon + truncated address text (single line, ellipsis)

### Data Sources

| Field           | Source                                  | Exists?                |
| --------------- | --------------------------------------- | ---------------------- |
| Cover image     | `events.cover_image`                    | Yes                    |
| Event name      | `events.name`                           | Yes                    |
| Description     | `events.description`                    | Yes                    |
| Start date      | `events.start_date`                     | Yes                    |
| End date        | `events.end_date`                       | Yes                    |
| Location        | `event_addresses` (primary)             | Yes (via relationship) |
| Social links    | `contact_links` (polymorphic on Event)  | Yes (model exists)     |
| Categories/tags | `events.involvement_types` (JSON array) | Yes                    |

### Social Icons

The existing `EventDetails.vue` component (`resources/js/components/features/organiser/EventDetails.vue`) already implements the social icon display logic with SVG images stored at `/storage/icons/social/`. Platforms supported:

| Platform    | Active Icon              | Inactive Icon        |
| ----------- | ------------------------ | -------------------- |
| Facebook    | `facebook-gradient.svg`  | `facebook-gray.svg`  |
| LinkedIn    | `linkedin-gradient.svg`  | `linkedin-gray.svg`  |
| Instagram   | `instagram-gradient.svg` | `instagram-gray.svg` |
| X (Twitter) | `x-gradient.svg`         | `x-gray.svg`         |
| Google      | `google-gradient.svg`    | `google-gray.svg`    |
| WhatsApp    | `whatsapp-gradient.svg`  | `whatsapp-gray.svg`  |

Social link data comes from the polymorphic `contact_links` table where `linkable_type = App\Models\Event`.

### Edit Button

The "Edit" button navigates to the event edit form (the 6-step creation wizard in edit mode, or a dedicated edit page). Implementation TBD - initially can link to the create event form pre-populated with event data.

### Category Badges

The `involvement_types` JSON array on the Event model stores values like `visitors`, `external_teams`, `sponsors`, `speakers`, `in_house_crew`, `external_crew`. These need a display label mapping:

```typescript
const involvementLabels: Record<InvolvementType, string> = {
    visitors: 'Exhibition',
    external_teams: 'Partnership',
    sponsors: 'Sponsored',
    speakers: 'Conference',
    in_house_crew: 'In-House',
    external_crew: 'External Crew',
};
```

The Figma shows these as pill badges (e.g., "Conference", "Exhibition") with `bg-eventlink` gradient and white text.

---

## 5. Section 3: Task Tracker

### Visual Design (from Figma)

Full-width section with a header bar and a table:

#### Header Row

- **Title:** "Task Tracker" (28px, bold)
- **AI button:** "AI Task Suggestions" button with robot icon (right-aligned, accent style, **UI-only for now**)

#### Filter/Action Bar

- **Left filters:**
    - "My Team" dropdown (purple pill, with caret) - filters tasks by the current user's team
    - "All Tasks" dropdown (green pill, with caret) - filters by status (All Tasks, Doing, Done, etc.)
- **Right actions:**
    - "+ Add" button (green, creates new task)
    - Pencil/Edit button (enters bulk edit mode)
    - Share button (share icon)
    - Lock/Archive button (lock icon)

#### Table Columns

| Column   | Width  | Content                                                                              |
| -------- | ------ | ------------------------------------------------------------------------------------ |
| Due      | ~120px | Relative date ("Yesterday", "Today, 14:00", "Tomorrow", "5 September", "26/08/2025") |
| Status   | ~80px  | Colored badge (see below)                                                            |
| Task     | flex-1 | Task title text (single line, truncated)                                             |
| Priority | ~200px | Flag icon + attachment count + comment count + "Open" button                         |

#### Status Badges

| Status      | Display   | Background        | Text Color | Style                        |
| ----------- | --------- | ----------------- | ---------- | ---------------------------- |
| `revise`    | Revise    | `#CA471E` (solid) | White      | Filled pill                  |
| `doing`     | Doing     | `#3B82F6` (solid) | White      | Filled pill                  |
| `waiting`   | Waiting   | `#9CA3AF` (solid) | White      | Filled pill                  |
| `done`      | Done      | `#36C1AA` (solid) | White      | Filled pill                  |
| `approved`  | Approved  | Transparent       | `#36C1AA`  | Outlined pill (green border) |
| `cancelled` | Cancelled | Transparent       | `#CA471E`  | Outlined pill (red border)   |

#### Priority Flag

Tasks can have a flag icon in the Priority column to indicate high importance. The flag color matches the task's priority level:

| Priority | Flag Color    |
| -------- | ------------- |
| `urgent` | Red           |
| `high`   | Orange        |
| `medium` | No flag shown |
| `low`    | No flag shown |

#### Row Metadata

Each row shows (right side):

- Attachment count: paper clip icon + number (e.g., "8")
- Comment count: chat bubble icon + number (e.g., "48")
- "Open" button: outlined pill that opens the task detail view

#### Pagination

- Bottom left: "Page 1 / 5" text
- Bottom right: Previous/next arrows (`navigate_before`, `navigate_next` icons)
- **Page size:** 8 tasks per page (matching Figma's 8 visible rows)

### Filtering Logic

**"My Team" dropdown options:**

- My Team (default) - shows tasks assigned to the current user's team
- All Teams - shows all tasks
- Specific team names from the organization's teams

**"All Tasks" dropdown options:**

- All Tasks (default) - no status filter
- Individual statuses: Doing, Waiting, Revise, Done, Approved, Cancelled

### Sorting

Columns are sortable (sort icons visible in Figma on Due, Status, Priority columns):

- **Due:** Ascending/descending by `plan_end_date`
- **Status:** Custom order: revise > doing > waiting > done > approved > cancelled
- **Priority:** urgent > high > medium > low

### "Open" Button Behavior

Clicking "Open" on a task row navigates to a task detail view. Implementation options:

- Opens a slide-over panel on the right
- Opens a modal
- Navigates to a dedicated task page

For initial implementation, a modal/slide-over is recommended to keep the user on the workspace page.

### Add Task

The "+ Add" button opens a modal (`AddTaskModal.vue`) with fields:

- Title (required)
- Description (optional)
- Due date (date picker)
- Priority (select: low, medium, high, urgent)
- Status (select, defaults to "doing")
- Assignees (multi-select from event members)
- Category (select from task_categories)

### AI Task Suggestions

The "AI Task Suggestions" button is **UI-only for now**. It renders as a styled button but clicking it shows a "Coming Soon" tooltip or disabled state. AI integration will be added later.

### Data Source

Tasks come from the `event_tasks` table, loaded via eager loading:

```php
$event->tasks()
    ->with(['owner', 'assignments.user', 'category'])
    ->withCount(['assignments', 'logs']) // for comment-like counts
    ->orderBy('plan_end_date')
    ->paginate(8);
```

**Note:** The current `event_tasks` table stores attachment and comment counts differently than displayed. Attachments use the polymorphic `event_attachments` table. Comments don't have a dedicated table for tasks yet - the existing `event_task_announcement_comments` table is for announcements, not tasks.

---

## 6. Section 4: Team Drive

### Visual Design (from Figma)

Full-width section at the bottom of the page:

- **Header:** "Team Drive" title (28px, bold) + external link icon (opens full drive view)
- **Content:** Horizontal grid of folder icons with labels:
    - SCHEDULES
    - BUDGETING
    - VENUE
    - LEGAL
- **Folder icons:** 88x88px purple folder open icons (`folder_open` material icon, colored `#4b2976`)
- **Labels:** Uppercase text centered below each folder (14px)

### Behavior

- Clicking a folder navigates to a file browser view showing the folder's contents
- The external link icon in the header opens the full Team Drive page (separate route)
- Default folders (SCHEDULES, BUDGETING, VENUE, LEGAL) are created automatically when an event is created
- Users can create additional folders (not shown in initial Figma but supported by data model)

### Data Source

The Team Drive maps to the existing `event_drives` and `event_drive_contents` tables:

```
EventDrive (one per event, drive_type = 'local')
  └── EventDriveContent (content_type = 'folder', parent_id = null)
      ├── SCHEDULES
      ├── BUDGETING
      ├── VENUE
      └── LEGAL
```

**Current model structure:**

- `EventDrive` - container with `event_id`, `name`, `drive_type`
- `EventDriveContent` - hierarchical file/folder tree with `parent_id`, `content_type` (file/folder), `file_name`

### Default Folders

When an event is created, a default `EventDrive` should be created with 4 root-level `EventDriveContent` folders:

| Folder Name | content_type | parent_id |
| ----------- | ------------ | --------- |
| SCHEDULES   | folder       | null      |
| BUDGETING   | folder       | null      |
| VENUE       | folder       | null      |
| LEGAL       | folder       | null      |

This seeding should happen in the event creation flow (controller or observer).

---

## 7. Database Infrastructure

### Existing Tables (Ready to Use)

| Table                    | Status          | Notes                                                                                                |
| ------------------------ | --------------- | ---------------------------------------------------------------------------------------------------- |
| `events`                 | Ready           | Has all needed fields: name, slug, description, start_date, end_date, cover_image, involvement_types |
| `event_addresses`        | Ready           | Stores coordinates, gmap_url; linked via event_id                                                    |
| `event_tasks`            | Needs migration | Status enum needs extension (see below)                                                              |
| `event_task_assignments` | Ready           | Links tasks to users                                                                                 |
| `event_task_logs`        | Ready           | Audit trail for tasks                                                                                |
| `event_members`          | Needs migration | Needs onboarding tracking columns                                                                    |
| `event_drives`           | Ready           | File storage container                                                                               |
| `event_drive_contents`   | Ready           | Hierarchical file/folder structure                                                                   |
| `contact_links`          | Ready           | Polymorphic social links (linkable_type + linkable_id)                                               |
| `task_categories`        | Ready           | Seeded task categories                                                                               |
| `stages`                 | Ready           | Pre-Event, Mid-Event, Post-Event                                                                     |
| `teams`                  | Ready           | Organization teams                                                                                   |
| `event_attachments`      | Ready           | Polymorphic file attachments                                                                         |

### Required Migrations

#### Migration 1: Extend EventTask status enum

**Current `event_tasks.status` values:** `pending`, `in_progress`, `completed`, `cancelled`

**New values needed:** `revise`, `doing`, `waiting`, `done`, `approved`, `cancelled`

```php
// Migration: extend_event_task_statuses
Schema::table('event_tasks', function (Blueprint $table) {
    // status is a string column, not an enum, so no migration needed for values
    // But we need to update the model and any validation rules
});
```

Since `status` is stored as a string (not a DB-level enum), the migration is optional. The change is primarily:

- Update `EventTask` model with a status constants or PHP enum
- Update any Form Request validation rules
- Update the frontend `TaskStatus` enum in `types/task.ts`

**Status mapping from old to new:**

| Old Status    | New Status  | Notes      |
| ------------- | ----------- | ---------- |
| `pending`     | `waiting`   | Renamed    |
| `in_progress` | `doing`     | Renamed    |
| `completed`   | `done`      | Renamed    |
| `cancelled`   | `cancelled` | Unchanged  |
| (new)         | `revise`    | New status |
| (new)         | `approved`  | New status |

A data migration may be needed to update existing task records.

#### Migration 2: Add onboarding tracking to event_members

```php
Schema::table('event_members', function (Blueprint $table) {
    $table->unsignedTinyInteger('onboarding_step')->nullable()->after('joined_at');
    $table->timestamp('onboarding_dismissed_at')->nullable()->after('onboarding_step');
});
```

#### Migration 3: Seed default EventDrive folders on event creation

No migration needed - this is an application-level concern. Add to:

- An `EventObserver::created()` method, OR
- The event creation controller logic

### Tables NOT Needed (Removed from Old UI)

The old Stakeholder Management UI used these features that are **no longer on this page**:

- Announcements section → `event_task_announcements` table still exists but not shown on workspace
- Client-Task Approval section → no dedicated table, was mock data
- Surveys section → no table existed, was mock data
- Communities section → `event_communities` table still exists but not shown on workspace

These tables remain in the database but are not loaded on the EventIQ workspace page.

### Missing Infrastructure: Task Comments

The Figma design shows a comment count per task. Currently:

- `event_task_announcement_comments` exists (for announcements, not tasks)
- There is no `event_task_comments` table

**Options:**

1. Create a new `event_task_comments` table (recommended)
2. Use the polymorphic `event_attachments` pattern for comments
3. Use `event_task_logs` as a proxy for comments (not ideal)

**Recommended: Create `event_task_comments` table:**

```php
Schema::create('event_task_comments', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('event_task_id')->constrained()->cascadeOnDelete();
    $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
    $table->foreignUuid('parent_id')->nullable();
    $table->text('content');
    $table->boolean('is_active')->default(true);
    $table->timestamps();

    $table->foreign('parent_id')->references('id')->on('event_task_comments')->nullOnDelete();
    $table->index('event_task_id');
});
```

### Missing Infrastructure: Task Attachments Count

Attachments per task use the polymorphic `event_attachments` table:

- `attachable_type = 'App\Models\EventTask'`
- `attachable_id = event_task.id`

The `EventTask` model needs a `attachments()` morphMany relationship added:

```php
public function attachments(): MorphMany
{
    return $this->morphMany(EventAttachment::class, 'attachable');
}
```

---

## 8. Backend Requirements

### Route

```php
// routes/organiser.php - uncomment and modify the event-specific route block

Route::prefix('events/{event:slug}')
    ->name('events.')
    ->group(function () {
        Route::get('/', [EventManagementController::class, 'show'])->name('show');
    });
```

**Full URL:** `/org/{organization:slug}/organiser/events/{event:slug}`
**Named route:** `organiser.events.show`
**Middleware chain:** `auth`, `onboarding.complete`, `org.member`, `org.bind`, `track.portal:organizer`, `throttle:web`

### Controller: EventManagementController

**File:** `app/Http/Controllers/EventManagementController.php`

```php
class EventManagementController extends Controller
{
    public function show(Organization $organization, Event $event): Response
    {
        // Verify event belongs to organization
        abort_unless($event->organization_id === $organization->id, 404);

        // Get current user's event membership
        $eventMember = $event->members()
            ->where('user_id', auth()->id())
            ->with('team', 'eventRole')
            ->first();

        // Eager load event data
        $event->load([
            'addresses' => fn ($q) => $q->where('is_primary', true),
        ]);

        // Load contact links for social icons
        $contactLinks = ContactLink::where('linkable_type', Event::class)
            ->where('linkable_id', $event->id)
            ->get();

        // Load paginated tasks
        $tasks = $event->tasks()
            ->with(['owner', 'assignments.user', 'category'])
            ->withCount(['assignments', 'attachments', 'comments'])
            ->orderBy('plan_end_date')
            ->paginate(8);

        // Load team drive folders
        $drive = $event->drives()->with([
            'contents' => fn ($q) => $q->whereNull('parent_id')
                ->where('content_type', 'folder')
                ->orderBy('file_name'),
        ])->first();

        // Calculate days until event
        $daysUntilEvent = now()->diffInDays($event->start_date, false);

        return Inertia::render('organiser/Dashboard', [
            'event' => $event,
            'organization' => $organization,
            'eventMember' => $eventMember,
            'contactLinks' => $contactLinks,
            'tasks' => $tasks,
            'drive' => $drive,
            'daysUntilEvent' => $daysUntilEvent,
        ]);
    }
}
```

### Task API Endpoints (for AJAX operations)

These will be needed for the Task Tracker's interactive features:

| Method   | Route                     | Controller                         | Purpose                            |
| -------- | ------------------------- | ---------------------------------- | ---------------------------------- |
| `GET`    | `.../tasks`               | `EventTaskController@index`        | Paginated task list (with filters) |
| `POST`   | `.../tasks`               | `EventTaskController@store`        | Create new task                    |
| `PUT`    | `.../tasks/{task}`        | `EventTaskController@update`       | Update task                        |
| `DELETE` | `.../tasks/{task}`        | `EventTaskController@destroy`      | Delete task                        |
| `PUT`    | `.../tasks/{task}/status` | `EventTaskController@updateStatus` | Quick status change                |

### Deferred Props

For performance, the task list and drive contents should use Inertia v2 deferred props so the page shell loads first:

```php
return Inertia::render('organiser/Dashboard', [
    'event' => $event,
    'organization' => $organization,
    'eventMember' => $eventMember,
    'contactLinks' => $contactLinks,
    'daysUntilEvent' => $daysUntilEvent,
    // Deferred props - load after initial page render
    'tasks' => Inertia::defer(fn () => $tasks),
    'drive' => Inertia::defer(fn () => $drive),
]);
```

---

## 9. File Inventory

### Files to CREATE

| File                                                             | Purpose                                    |
| ---------------------------------------------------------------- | ------------------------------------------ |
| `app/Http/Controllers/EventManagementController.php`             | Main controller for workspace page         |
| `resources/js/components/features/eventiq/OnboardingStepper.vue` | 4-step progress stepper                    |
| `resources/js/components/features/eventiq/EventDetailsHero.vue`  | Event cover image + details panel          |
| `resources/js/components/features/eventiq/TaskTracker.vue`       | Task table with filters and pagination     |
| `resources/js/components/features/eventiq/TaskStatusBadge.vue`   | Status badge component with color variants |
| `resources/js/components/features/eventiq/TaskRow.vue`           | Individual task row in the table           |
| `resources/js/components/features/eventiq/TaskFilters.vue`       | Filter dropdowns (team, status)            |
| `resources/js/components/features/eventiq/AddTaskModal.vue`      | Modal for creating/editing tasks           |
| `resources/js/components/features/eventiq/TeamDrive.vue`         | Folder grid display                        |
| `database/migrations/XXXX_add_onboarding_to_event_members.php`   | Onboarding columns                         |
| `database/migrations/XXXX_create_event_task_comments_table.php`  | Task comments                              |
| `app/Models/EventTaskComment.php`                                | Task comment model                         |
| `database/factories/EventTaskCommentFactory.php`                 | Factory for task comments                  |
| `app/Http/Requests/StoreEventTaskRequest.php`                    | Form request for task creation             |
| `app/Http/Requests/UpdateEventTaskRequest.php`                   | Form request for task updates              |
| `tests/Feature/EventManagementTest.php`                          | Feature tests for workspace page           |

### Files to MODIFY

| File                                                          | Change                                                                           |
| ------------------------------------------------------------- | -------------------------------------------------------------------------------- |
| `routes/organiser.php`                                        | Uncomment event-specific route block, wire to `EventManagementController`        |
| `resources/js/Pages/organiser/Dashboard.vue`                  | **Full rewrite** - replace 751-line mock UI with 4-section workspace             |
| `resources/js/components/Sidebar.vue`                         | Replace `mockEvent` with real event data from Inertia props                      |
| `resources/js/components/TopBar.vue`                          | Replace `userData` constant with real Inertia auth + event data                  |
| `app/Models/EventTask.php`                                    | Add `attachments()` morphMany, add `comments()` hasMany, update status constants |
| `app/Models/EventMember.php`                                  | Add `onboarding_step` and `onboarding_dismissed_at` to `$fillable` and `casts`   |
| `app/Models/Event.php`                                        | Add `contactLinks()` morphMany relationship                                      |
| `resources/js/types/task.ts`                                  | Update `TaskStatus` enum to match new statuses                                   |
| `resources/js/types/index.d.ts`                               | Add EventTask, EventMember, TaskTracker-related types                            |
| `resources/js/components/features/organization/EventCard.vue` | Use Wayfinder route helper instead of hardcoded URL for `manageEventUrl`         |

### Files to DELETE

| File                                     | Reason                                                                                                                        |
| ---------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------- |
| `resources/js/Pages/organiser/Event.vue` | Old Stakeholder Management page (1235 lines of mock data). Completely replaced by new workspace rendered via `Dashboard.vue`. |

### Files to EVALUATE for Deletion

These components were used by the old Stakeholder Management UI. Verify they are not imported elsewhere before deleting:

| File                                                      | Check                           |
| --------------------------------------------------------- | ------------------------------- |
| `resources/js/components/dashboard/AnnouncementsCard.vue` | Only used in old Dashboard.vue? |
| `resources/js/components/dashboard/AssignmentsCard.vue`   | Only used in old Dashboard.vue? |

### Existing Components to REUSE

| Component          | Location                                         | Use                                                                       |
| ------------------ | ------------------------------------------------ | ------------------------------------------------------------------------- |
| `EventDetails.vue` | `components/features/organiser/EventDetails.vue` | Reference for social icon logic; may refactor into `EventDetailsHero.vue` |
| `TaskTabs.vue`     | `components/features/organiser/TaskTabs.vue`     | Reference for task category tabs pattern                                  |
| `Button.vue`       | `components/ui/Button.vue`                       | All buttons                                                               |
| `Avatar.vue`       | `components/ui/Avatar.vue`                       | User avatars in task assignments                                          |
| `Icon`             | `@iconify/vue`                                   | All icons                                                                 |

---

## 10. TypeScript Types

### New/Updated Types Needed

```typescript
// types/task.ts - UPDATED
export enum TaskStatus {
    Revise = 'revise',
    Doing = 'doing',
    Waiting = 'waiting',
    Done = 'done',
    Approved = 'approved',
    Cancelled = 'cancelled',
}

export enum TaskPriority {
    Low = 'low',
    Medium = 'medium',
    High = 'high',
    Urgent = 'urgent',
}

// types/index.d.ts - NEW interfaces
export interface EventTask {
    id: string;
    event_id: string;
    title: string;
    description: string | null;
    status: TaskStatus;
    priority: TaskPriority;
    plan_start_date: string | null;
    plan_end_date: string | null;
    actual_start_date: string | null;
    actual_end_date: string | null;
    sequence: number;
    owner: User | null;
    category: TaskCategory | null;
    assignments_count: number;
    attachments_count: number;
    comments_count: number;
}

export interface EventAddress {
    id: string;
    address_no: string | null;
    gmap_url: string | null;
    latitude: number | null;
    longitude: number | null;
    is_primary: boolean;
}

export interface ContactLink {
    id: string;
    platform: string;
    url: string;
}

export interface EventDriveFolder {
    id: string;
    file_name: string;
    content_type: 'folder' | 'file';
    children_count?: number;
}

export interface EventMemberOnboarding {
    id: string;
    onboarding_step: number | null;
    onboarding_dismissed_at: string | null;
    team: Team | null;
    event_role: EventRole | null;
}

export interface EventWorkspaceProps {
    event: Event & {
        addresses: EventAddress[];
    };
    organization: Organization;
    eventMember: EventMemberOnboarding | null;
    contactLinks: ContactLink[];
    tasks: PaginatedResponse<EventTask>;
    drive: {
        id: string;
        contents: EventDriveFolder[];
    } | null;
    daysUntilEvent: number;
}

export interface PaginatedResponse<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
}
```

---

## 11. Key Decisions

These decisions were made during the planning session:

| Decision                       | Choice                    | Rationale                                                                                                                                                            |
| ------------------------------ | ------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Old UI handling                | **Full replace**          | Delete old Stakeholder Management code entirely; build new workspace from scratch                                                                                    |
| AI Task Suggestions            | **UI only for now**       | Show button as placeholder; AI integration deferred to later phase                                                                                                   |
| Onboarding stepper persistence | **Dismissible forever**   | Once "Ignore" is clicked, the stepper never shows again for that user+event. Stored via `onboarding_dismissed_at` timestamp                                          |
| Task status handling           | **Extend statuses**       | Add new statuses (`revise`, `doing`, `waiting`, `done`, `approved`) to database rather than mapping to existing values. Requires data migration for existing records |
| Page file                      | **Reuse `Dashboard.vue`** | The workspace renders via `resources/js/Pages/organiser/Dashboard.vue` (rewritten)                                                                                   |
| Task pagination                | **Server-side**           | 8 tasks per page, standard Laravel pagination                                                                                                                        |
| Team Drive storage             | **Cloudflare R2**         | Uses existing `event_drives` infrastructure with `drive_type = 'local'`                                                                                              |
