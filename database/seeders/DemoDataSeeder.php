<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Event;
use App\Models\EventMember;
use App\Models\EventMemberRole;
use App\Models\EventMeasure;
use App\Models\EventTask;
use App\Models\EventTaskAssignment;
use App\Models\Kpi;
use App\Models\KpiUnit;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Organization;
use App\Models\OrganizationCollaboration;
use App\Models\OrganizationType;
use App\Models\Promotion;
use App\Models\Role;
use App\Models\Stage;
use App\Models\TaskCategory;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    /**
     * Seed comprehensive demo data for the EventLink platform.
     */
    public function run(): void
    {
        $this->command->info('🌱 Seeding demo data...');

        // Create demo users
        $this->command->info('Creating users...');
        $users = $this->createUsers();

        // Create organizations with teams
        $this->command->info('Creating organizations and teams...');
        $organizations = $this->createOrganizationsWithTeams($users);

        // Create organization collaborations
        $this->command->info('Creating organization collaborations...');
        $this->createCollaborations($organizations, $users);

        // Create events with full details
        $this->command->info('Creating events...');
        $events = $this->createEvents($organizations, $users);

        // Skip tickets, promotions, orders, tasks for now - focus on team management demo
        // These can be added back later with proper duplicate checking
        // $this->command->info('Creating tickets and promotions...');
        // $this->createTicketsAndPromotions($events);

        // $this->command->info('Creating orders...');
        // $this->createOrders($events, $users);

        // $this->command->info('Creating tasks and assignments...');
        // $this->createTasksAndAssignments($events, $users);

        // $this->command->info('Creating event members...');
        // $this->createEventMembers($events, $users);

        // $this->command->info('Creating event measures...');
        // $this->createEventMeasures($events);

        $this->command->info('✅ Demo data seeded successfully!');
    }

    private function createUsers(): array
    {
        $organizer = Role::where('code', 'organizer')->first();
        $partner = Role::where('code', 'partner')->first();

        $usersData = [
            [
                'full_name' => 'Sarah Johnson',
                'display_name' => 'sarahj',
                'email' => 'sarah@eventlink.com',
            ],
            [
                'full_name' => 'Michael Chen',
                'display_name' => 'mchen',
                'email' => 'michael@eventlink.com',
            ],
            [
                'full_name' => 'Emma Rodriguez',
                'display_name' => 'emmarodz',
                'email' => 'emma@eventlink.com',
            ],
            [
                'full_name' => 'James Wilson',
                'display_name' => 'jwilson',
                'email' => 'james@eventlink.com',
            ],
            [
                'full_name' => 'Christopher Nolan',
                'display_name' => 'cnolan',
                'email' => 'christopher@eventlink.com',
            ],
            [
                'full_name' => 'Mitsosine Kemmenvloops',
                'display_name' => 'mkemmen',
                'email' => 'mitsosine@eventlink.com',
            ],
            [
                'full_name' => 'Captain America',
                'display_name' => 'captamerica',
                'email' => 'captain@eventlink.com',
            ],
            [
                'full_name' => 'Prakaua Rugmarab',
                'display_name' => 'prugmarab',
                'email' => 'prakaua@eventlink.com',
            ],
        ];

        $users = [];
        foreach ($usersData as $userData) {
            $user = User::firstOrCreate(
                ['email' => $userData['email']],
                array_merge($userData, [
                    'password' => bcrypt('password'),
                    'onboarding_completed' => true,
                    'is_active' => true,
                ])
            );

            // Attach organizer role if not already attached
            if (! $user->roles()->where('roles.id', $organizer->id)->exists()) {
                $user->roles()->attach($organizer->id);
            }

            $users[] = $user;
        }

        return $users;
    }

    private function createOrganizationsWithTeams(array $users): array
    {
        $types = OrganizationType::all();

        $organizationsData = [
            [
                'owner_id' => $users[0]->id,
                'organization_type_id' => $types->where('name', 'Corporate')->first()->id,
                'name' => 'TechVentures Global',
                'slug' => 'techventures-global',
                'description' => 'Leading technology conference organizer',
                'is_active' => true,
            ],
            [
                'owner_id' => $users[1]->id,
                'organization_type_id' => $types->where('name', 'Startup')->first()->id,
                'name' => 'StartupHub Events',
                'slug' => 'startuphub-events',
                'description' => 'Connecting startups and investors',
                'is_active' => true,
            ],
            [
                'owner_id' => $users[2]->id,
                'organization_type_id' => $types->where('name', 'Educational')->first()->id,
                'name' => 'EduConnect Asia',
                'slug' => 'educonnect-asia',
                'description' => 'Educational conferences and workshops',
                'is_active' => true,
            ],
        ];

        $organizations = [];
        foreach ($organizationsData as $orgData) {
            $organizations[] = Organization::firstOrCreate(
                ['slug' => $orgData['slug']],
                $orgData
            );
        }

        // Attach users to organizations with roles (only if not already attached)
        if (! $organizations[0]->users()->where('users.id', $users[0]->id)->exists()) {
            $organizations[0]->users()->attach($users[0]->id, ['role' => 'owner', 'joined_at' => now()]);
        }
        if (! $organizations[0]->users()->where('users.id', $users[1]->id)->exists()) {
            $organizations[0]->users()->attach($users[1]->id, ['role' => 'admin', 'joined_at' => now()]);
        }
        if (! $organizations[0]->users()->where('users.id', $users[2]->id)->exists()) {
            $organizations[0]->users()->attach($users[2]->id, ['role' => 'member', 'joined_at' => now()]);
        }
        if (! $organizations[0]->users()->where('users.id', $users[4]->id)->exists()) {
            $organizations[0]->users()->attach($users[4]->id, ['role' => 'member', 'joined_at' => now()]);
        }
        if (! $organizations[0]->users()->where('users.id', $users[5]->id)->exists()) {
            $organizations[0]->users()->attach($users[5]->id, ['role' => 'member', 'joined_at' => now()]);
        }
        if (! $organizations[0]->users()->where('users.id', $users[6]->id)->exists()) {
            $organizations[0]->users()->attach($users[6]->id, ['role' => 'member', 'joined_at' => now()]);
        }
        if (! $organizations[0]->users()->where('users.id', $users[7]->id)->exists()) {
            $organizations[0]->users()->attach($users[7]->id, ['role' => 'member', 'joined_at' => now()]);
        }

        if (! $organizations[1]->users()->where('users.id', $users[1]->id)->exists()) {
            $organizations[1]->users()->attach($users[1]->id, ['role' => 'owner', 'joined_at' => now()]);
        }
        if (! $organizations[1]->users()->where('users.id', $users[3]->id)->exists()) {
            $organizations[1]->users()->attach($users[3]->id, ['role' => 'admin', 'joined_at' => now()]);
        }

        if (! $organizations[2]->users()->where('users.id', $users[2]->id)->exists()) {
            $organizations[2]->users()->attach($users[2]->id, ['role' => 'owner', 'joined_at' => now()]);
        }

        // Create teams with members
        foreach ($organizations as $index => $organization) {
            $coreTeam = Team::firstOrCreate(
                [
                    'organization_id' => $organization->id,
                    'name' => 'Core Team',
                ],
                [
                    'description' => 'Main event planning team',
                    'is_core_team' => true,
                    'is_active' => true,
                ]
            );

            $operationsTeam = Team::firstOrCreate(
                [
                    'organization_id' => $organization->id,
                    'name' => 'Operations Team',
                ],
                [
                    'description' => 'Operations and logistics',
                    'is_core_team' => false,
                    'is_active' => true,
                ]
            );

            // Add members to teams (only if not already added)
            $orgUsers = $organization->users()->get();

            // Add all users to Core Team
            foreach ($orgUsers as $user) {
                if (! $coreTeam->members()->where('users.id', $user->id)->exists()) {
                    $coreTeam->members()->attach($user->id, [
                        'role' => $user->pivot->role === 'owner' ? 'lead' : 'member',
                        'joined_at' => now()->subDays(rand(10, 60)),
                    ]);
                }
            }

            // Add specific users with roles to Operations Team (for first organization)
            if ($index === 0 && count($users) >= 8) {
                $operationsMembers = [
                    ['user' => $users[4], 'role' => 'Project Manager'],
                    ['user' => $users[5], 'role' => 'Project Manager'],
                    ['user' => $users[6], 'role' => 'Chief of HR'],
                    ['user' => $users[7], 'role' => 'Event Leader'],
                ];

                foreach ($operationsMembers as $member) {
                    if (! $operationsTeam->members()->where('users.id', $member['user']->id)->exists()) {
                        $operationsTeam->members()->attach($member['user']->id, [
                            'role' => $member['role'],
                            'joined_at' => now()->subDays(rand(10, 60)),
                        ]);
                    }
                }
            } else {
                // For other organizations, add random members
                foreach ($orgUsers as $user) {
                    if (rand(0, 1) && ! $operationsTeam->members()->where('users.id', $user->id)->exists()) {
                        $operationsTeam->members()->attach($user->id, [
                            'role' => 'member',
                            'joined_at' => now()->subDays(rand(10, 60)),
                        ]);
                    }
                }
            }
        }

        // Set active organizations
        $users[0]->update(['active_organization_id' => $organizations[0]->id]);
        $users[1]->update(['active_organization_id' => $organizations[1]->id]);
        $users[2]->update(['active_organization_id' => $organizations[2]->id]);

        return $organizations;
    }

    private function createCollaborations(array $organizations, array $users): void
    {
        // Create accepted collaboration between org 0 and org 1
        OrganizationCollaboration::firstOrCreate(
            [
                'organization_id' => $organizations[0]->id,
                'collaborator_organization_id' => $organizations[1]->id,
            ],
            [
                'status' => 'accepted',
                'invited_by' => $users[0]->id,
                'accepted_at' => now()->subDays(15),
            ]
        );

        // Create accepted collaboration between org 0 and org 2
        OrganizationCollaboration::firstOrCreate(
            [
                'organization_id' => $organizations[0]->id,
                'collaborator_organization_id' => $organizations[2]->id,
            ],
            [
                'status' => 'accepted',
                'invited_by' => $users[0]->id,
                'accepted_at' => now()->subDays(10),
            ]
        );

        // Create pending collaboration from org 1 to org 2
        OrganizationCollaboration::firstOrCreate(
            [
                'organization_id' => $organizations[1]->id,
                'collaborator_organization_id' => $organizations[2]->id,
            ],
            [
                'status' => 'pending',
                'invited_by' => $users[1]->id,
            ]
        );
    }

    private function createEvents(array $organizations, array $users): array
    {
        $stages = Stage::all();
        $activities = Activity::all();

        $eventData = [
            [
                'organization' => $organizations[0],
                'name' => 'TechSummit 2026',
                'description' => 'Annual technology innovation summit featuring cutting-edge technologies and industry leaders',
                'stage' => 'Pre-Event',
                'activity' => '🤝 Networking',
                'start_date' => now()->addMonths(2),
                'end_date' => now()->addMonths(2)->addDays(3),
                'attendees' => 1500,
                'exhibitors' => 50,
                'venue' => 'Bangkok International Convention Center',
                'status' => 'ongoing',
            ],
            [
                'organization' => $organizations[0],
                'name' => 'AI & Machine Learning Workshop',
                'description' => 'Hands-on workshop covering the latest in AI and ML technologies',
                'stage' => 'Pre-Event',
                'activity' => '🎓 Education',
                'start_date' => now()->addWeeks(3),
                'end_date' => now()->addWeeks(3)->addDays(1),
                'attendees' => 200,
                'exhibitors' => 10,
                'venue' => 'Tech Hub Bangkok',
                'status' => 'ongoing',
            ],
            [
                'organization' => $organizations[1],
                'name' => 'Startup Pitch Competition 2026',
                'description' => 'Quarterly pitch competition connecting startups with investors',
                'stage' => 'Pre-Event',
                'activity' => '🏆 Competitions',
                'start_date' => now()->addMonths(1),
                'end_date' => now()->addMonths(1)->addDays(1),
                'attendees' => 500,
                'exhibitors' => 0,
                'venue' => 'StartupHub Office',
                'status' => 'ongoing',
            ],
            [
                'organization' => $organizations[1],
                'name' => 'Tech Expo Thailand 2026',
                'description' => 'Largest technology exhibition in Southeast Asia',
                'stage' => 'Pre-Event',
                'activity' => '🏬 Expos / Trade Shows',
                'start_date' => now()->addMonths(4),
                'end_date' => now()->addMonths(4)->addDays(4),
                'attendees' => 10000,
                'exhibitors' => 200,
                'venue' => 'BITEC Bangna',
                'status' => 'draft',
            ],
            [
                'organization' => $organizations[2],
                'name' => 'Education Innovation Conference',
                'description' => 'Exploring the future of education with technology',
                'stage' => 'Pre-Event',
                'activity' => '🎓 Education',
                'start_date' => now()->addWeeks(6),
                'end_date' => now()->addWeeks(6)->addDays(2),
                'attendees' => 800,
                'exhibitors' => 30,
                'venue' => 'Chulalongkorn University',
                'status' => 'ongoing',
            ],
        ];

        $events = [];
        foreach ($eventData as $data) {
            $stage = $stages->where('name', $data['stage'])->first();
            $activity = $activities->where('name', $data['activity'])->first();

            $slug = Str::slug($data['name']);
            $event = Event::firstOrCreate(
                ['slug' => $slug],
                [
                    'organization_id' => $data['organization']->id,
                    'stage_id' => $stage->id,
                    'created_by' => $users[0]->id,
                    'name' => $data['name'],
                    'description' => $data['description'],
                    'start_date' => $data['start_date'],
                    'end_date' => $data['end_date'],
                    'attendees' => $data['attendees'],
                    'exhibitors' => $data['exhibitors'],
                    'venue' => $data['venue'],
                    'status' => $data['status'],
                    'is_public' => true,
                ]
            );

            // Skip activity association for now as it requires sub_activity_id
            // which is a more complex relationship

            $events[] = $event;
        }

        return $events;
    }

    private function createTicketsAndPromotions(array $events): void
    {
        foreach ($events as $event) {
            // Create 2-4 ticket types per event
            $ticketCount = rand(2, 4);

            for ($i = 0; $i < $ticketCount; $i++) {
                $ticketTypes = [
                    ['name' => 'Early Bird', 'price' => 500, 'quantity' => 100],
                    ['name' => 'General Admission', 'price' => 800, 'quantity' => 300],
                    ['name' => 'VIP Pass', 'price' => 2500, 'quantity' => 50],
                    ['name' => 'Student Ticket', 'price' => 300, 'quantity' => 100],
                ];

                $type = $ticketTypes[$i % count($ticketTypes)];

                Ticket::create([
                    'event_id' => $event->id,
                    'name' => $type['name'],
                    'description' => "Access to {$event->name}",
                    'price' => $type['price'],
                    'quantity' => $type['quantity'],
                    'max_per_user' => 5,
                    'quantity_sold' => rand(0, (int) ($type['quantity'] * 0.7)),
                    'is_active' => true,
                    'sales_start_at' => now()->subDays(30),
                    'sales_end_at' => $event->start_date->subDay(),
                ]);
            }

            // Create 1-2 promotions per event
            $promoCount = rand(1, 2);
            for ($i = 0; $i < $promoCount; $i++) {
                Promotion::create([
                    'event_id' => $event->id,
                    'name' => $i === 0 ? 'Early Bird Discount' : 'Group Discount',
                    'code' => strtoupper(Str::random(6)),
                    'description' => $i === 0 ? 'Early bird discount for first attendees' : 'Discount for group bookings',
                    'type' => $i === 0 ? 'percentage' : 'fixed',
                    'value' => $i === 0 ? 20 : 100,
                    'max_uses' => 100,
                    'uses_count' => rand(0, 50),
                    'min_quantity' => 1,
                    'is_active' => true,
                    'valid_from' => now()->subDays(15),
                    'valid_until' => $event->start_date->subWeek(),
                ]);
            }
        }
    }

    private function createOrders(array $events, array $users): void
    {
        foreach ($events as $event) {
            $tickets = $event->tickets;

            // Create 5-10 orders per event
            $orderCount = rand(5, 10);

            for ($i = 0; $i < $orderCount; $i++) {
                $user = $users[array_rand($users)];
                $ticket = $tickets->random();

                $quantity = rand(1, 3);
                $subtotal = $ticket->price * $quantity;
                $discount = rand(0, 1) ? rand(0, (int) ($subtotal * 0.2)) : 0;
                $tax = ($subtotal - $discount) * 0.07;
                $total = $subtotal - $discount + $tax;

                $order = Order::create([
                    'order_number' => Order::generateOrderNumber(),
                    'user_id' => $user->id,
                    'event_id' => $event->id,
                    'promotion_id' => $discount > 0 ? $event->promotions->random()?->id : null,
                    'subtotal' => $subtotal,
                    'discount' => $discount,
                    'tax' => $tax,
                    'total' => $total,
                    'currency' => 'THB',
                    'status' => rand(0, 10) > 2 ? 'paid' : 'pending',
                    'payment_method' => rand(0, 1) ? 'card' : 'promptpay',
                    'stripe_session_id' => 'cs_test_'.Str::random(20),
                    'stripe_payment_intent' => 'pi_'.Str::random(20),
                    'paid_at' => rand(0, 10) > 2 ? now()->subDays(rand(1, 30)) : null,
                ]);

                // Create order item
                OrderItem::create([
                    'order_id' => $order->id,
                    'ticket_id' => $ticket->id,
                    'quantity' => $quantity,
                    'unit_price' => $ticket->price,
                    'subtotal' => $subtotal,
                ]);
            }
        }
    }

    private function createTasksAndAssignments(array $events, array $users): void
    {
        $categories = TaskCategory::all();

        foreach ($events as $event) {
            // Create 5-8 tasks per event
            $taskCount = rand(5, 8);

            for ($i = 0; $i < $taskCount; $i++) {
                $category = $categories->random();

                $task = EventTask::create([
                    'event_id' => $event->id,
                    'stage_id' => $event->stage_id,
                    'task_category_id' => $category->id,
                    'owner_id' => $users[array_rand($users)]->id,
                    'title' => $this->getTaskTitle($category->name),
                    'description' => "Complete {$category->name} tasks for {$event->name}",
                    'status' => ['waiting', 'doing', 'done'][rand(0, 2)],
                    'priority' => ['low', 'medium', 'high', 'urgent'][rand(0, 3)],
                    'plan_start_date' => $event->start_date->subWeeks(rand(2, 8)),
                    'plan_end_date' => $event->start_date->subWeeks(rand(0, 1)),
                    'sequence' => $i,
                ]);

                // Assign task to 1-2 users
                $assignCount = rand(1, 2);
                for ($j = 0; $j < $assignCount; $j++) {
                    EventTaskAssignment::create([
                        'event_task_id' => $task->id,
                        'user_id' => $users[array_rand($users)]->id,
                        'assigned_by' => $users[0]->id,
                    ]);
                }
            }
        }
    }

    private function createEventMembers(array $events, array $users): void
    {
        foreach ($events as $event) {
            // Add 2-3 members per event
            $memberCount = rand(2, 3);

            for ($i = 0; $i < $memberCount; $i++) {
                $user = $users[array_rand($users)];

                $member = EventMember::create([
                    'event_id' => $event->id,
                    'user_id' => $user->id,
                    'joined_at' => now()->subDays(rand(10, 60)),
                ]);

                // Assign role to member
                EventMemberRole::create([
                    'event_member_id' => $member->id,
                    'event_role_id' => rand(1, 3), // Random event role
                ]);
            }
        }
    }

    private function createEventMeasures(array $events): void
    {
        $kpis = Kpi::all();
        $units = KpiUnit::all();

        foreach ($events as $event) {
            // Create 3-5 KPI measures per event
            $measureCount = rand(3, 5);

            for ($i = 0; $i < $measureCount; $i++) {
                $kpi = $kpis->random();
                $unit = $units->random();

                EventMeasure::create([
                    'event_id' => $event->id,
                    'kpi_id' => $kpi->id,
                    'kpi_unit_id' => $unit->id,
                    'target_value' => rand(100, 5000),
                    'actual_value' => rand(0, 1) ? rand(80, 4500) : null,
                ]);
            }
        }
    }

    private function getTaskTitle(string $category): string
    {
        $titles = [
            'Logistics' => ['Book venue', 'Arrange transportation', 'Order equipment', 'Setup signage'],
            'Marketing' => ['Create social media campaign', 'Design promotional materials', 'Contact media partners', 'Launch email campaign'],
            'Technical' => ['Setup AV equipment', 'Test WiFi network', 'Configure registration system', 'Prepare backup power'],
            'Content' => ['Confirm speakers', 'Prepare presentation materials', 'Schedule sessions', 'Create event agenda'],
            'Design' => ['Design event branding', 'Create booth graphics', 'Prepare name badges', 'Design stage backdrop'],
            'Finance' => ['Prepare budget', 'Process vendor payments', 'Track expenses', 'Invoice sponsors'],
            'Operations' => ['Create run-of-show', 'Assign staff roles', 'Prepare contingency plans', 'Coordinate volunteers'],
            'Communications' => ['Send attendee updates', 'Prepare welcome packets', 'Draft sponsor communications', 'Create FAQ document'],
        ];

        $categoryTitles = $titles[$category] ?? ['Complete task'];

        return $categoryTitles[array_rand($categoryTitles)];
    }
}
