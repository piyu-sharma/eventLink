<script setup lang="ts">
import TaskTable from '@/components/features/organiser/TaskTable.vue';
import TaskTabs from '@/components/features/organiser/TaskTabs.vue';
import AddTaskModal from '@/components/features/organiser/AddTaskModal.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import { organizationTaskColumns } from '@/utils/tableColumns';
import { computed, onMounted, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { teamManagement } from '@/routes/org';
import axios from 'axios';

interface Team {
    id: string;
    name: string;
}

interface TaskOwner {
    id: string;
    name: string;
    avatar?: string;
    team?: string;
    team_id?: string;
}

interface Task {
    id: string;
    order?: number;
    title: string;
    description: string;
    status: string;
    priority: string;
    stage: string | null;
    category: string | null;
    owners?: TaskOwner[];
    owner?: TaskOwner | null;
    team_id: string | null;
    team_name: string | null;
    dueDate?: string;
    plan_end_date?: string | null;
    created_at?: string;
    fileCount?: number;
    commentCount?: number;
}

interface Props {
    teams?: Team[];
}

const props = withDefaults(defineProps<Props>(), {
    teams: () => [],
});

const page = usePage();

const tasks = ref<Task[]>([]);
const activeTab = ref<string>('all');
const isLoadingTasks = ref(false);

const eventSlug = computed(() => {
    const slug = (page.props as any).event?.slug || '';
    return slug;
});

const organizationSlug = computed(() => (page.props as any).organization?.slug || '');

// Get unique teams from tasks - check all assigned members
const teamsWithTasks = computed(() => {
    const teamMap = new Map<string, Team>();

    tasks.value.forEach(task => {
        // Add teams from all assigned members
        if (task.owners && task.owners.length > 0) {
            task.owners.forEach(owner => {
                if (owner.team_id && owner.team) {
                    teamMap.set(owner.team_id, {
                        id: owner.team_id,
                        name: owner.team,
                    });
                }
            });
        }

        // Fallback to task's primary team if no owners have teams
        if (task.team_id && task.team_name && !teamMap.has(task.team_id)) {
            teamMap.set(task.team_id, {
                id: task.team_id,
                name: task.team_name,
            });
        }
    });

    return Array.from(teamMap.values());
});

// All available tabs: team tabs + "All Tasks"
const availableTabs = computed(() => {
    return [
        ...teamsWithTasks.value.map(team => ({
            id: team.id,
            label: team.name,
        })),
        {
            id: 'all',
            label: 'All Tasks',
        },
    ];
});

// Filter tasks based on active tab - show task if ANY assigned member belongs to the team
const currentTasks = computed(() => {
    if (activeTab.value === 'all') {
        return tasks.value;
    }

    return tasks.value.filter(task => {
        // Check if any assigned member belongs to the active team
        if (task.owners && task.owners.length > 0) {
            return task.owners.some(owner => owner.team_id === activeTab.value);
        }

        // Fallback to task's primary team
        return task.team_id === activeTab.value;
    });
});

const loadTasks = async () => {
    if (!eventSlug.value || !organizationSlug.value) {
        console.error('Missing event or organization slug');
        return;
    }

    try {
        isLoadingTasks.value = true;
        const url = `/org/${organizationSlug.value}/organiser/${eventSlug.value}/tasks`;
        console.log('Loading tasks from:', url);

        const response = await axios.get(url);
        const apiTasks = response.data.tasks || [];

        // Transform API tasks to match Task interface
        tasks.value = apiTasks.map((apiTask: any) => {
            // Format due date as DD/MM/YYYY
            let dueDate = 'No due date';
            if (apiTask.plan_end_date) {
                const date = new Date(apiTask.plan_end_date);
                const day = String(date.getDate()).padStart(2, '0');
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const year = date.getFullYear();
                dueDate = `${day}/${month}/${year}`;
            }

            // Use assigned_members if available, otherwise fallback to owner
            const owners = apiTask.assigned_members && apiTask.assigned_members.length > 0
                ? apiTask.assigned_members
                : apiTask.owner
                    ? [apiTask.owner]
                    : [];

            return {
                id: apiTask.id,
                title: apiTask.title,
                description: apiTask.description,
                status: apiTask.status,
                priority: apiTask.priority,
                stage: apiTask.stage,
                category: apiTask.category,
                owners: owners,
                owner: owners[0] || apiTask.owner || null,
                team_id: apiTask.team_id,
                team_name: apiTask.team_name,
                dueDate: dueDate,
                plan_end_date: apiTask.plan_end_date,
                created_at: apiTask.created_at,
                fileCount: 0,
                commentCount: 0,
            };
        });

        console.log('Tasks loaded:', tasks.value.length);
    } catch (error) {
        console.error('Failed to load tasks:', error);
    } finally {
        isLoadingTasks.value = false;
    }
};

const navigateToTeamManagement = () => {
    let orgSlug = organizationSlug.value;

    if (!orgSlug) {
        const pathParts = window.location.pathname.split('/');
        const orgIndex = pathParts.indexOf('org');
        orgSlug = orgIndex !== -1 && pathParts[orgIndex + 1] ? pathParts[orgIndex + 1] : null;
    }

    if (orgSlug) {
        router.visit(teamManagement.url({ organization: orgSlug }));
    }
};

const handleTaskCreated = (responseData: any) => {
    console.log('Task created, response data:', responseData);

    const { task, assigned_members, team } = responseData;

    if (!task) {
        console.error('No task in response data:', responseData);
        return;
    }

    // Use assigned_members if available, otherwise fallback to owner
    const owners = assigned_members && assigned_members.length > 0
        ? assigned_members
        : task.owner
            ? [{
                id: task.owner.id,
                name: task.owner.display_name || task.owner.full_name || task.owner.email,
                avatar: task.owner.avatar_path,
            }]
            : [];

    // Format due date as DD/MM/YYYY
    let dueDate = 'No due date';
    if (task.plan_end_date) {
        const date = new Date(task.plan_end_date);
        const day = String(date.getDate()).padStart(2, '0');
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const year = date.getFullYear();
        dueDate = `${day}/${month}/${year}`;
    }

    // Add the task to the list
    const newTask: Task = {
        id: task.id,
        title: task.title,
        description: task.description,
        status: task.status,
        priority: task.priority,
        stage: task.stage?.name || null,
        category: task.category?.name || null,
        owners: owners,
        owner: owners[0] || null,
        team_id: team?.id || null,
        team_name: team?.name || null,
        dueDate: dueDate,
        plan_end_date: task.plan_end_date,
        created_at: task.created_at,
        fileCount: 0,
        commentCount: 0,
    };

    console.log('Adding new task to list:', newTask);
    tasks.value.unshift(newTask);

    // Switch to the team's tab if it has a team
    if (team && team.id) {
        console.log(`Switching to team tab: ${team.name} (${team.id})`);
        activeTab.value = team.id;
    } else {
        console.log('No team for this task, staying on current tab');
    }
};

const handleTabChange = (tabId: string) => {
    activeTab.value = tabId;
};

onMounted(() => {
    loadTasks();
});
</script>

<template>
    <div>
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-[24px]">Task Tracker</h2>
            <Button
                variant="primary"
                size="sm"
                leading-icon="mdi:auto-fix"
                class="rounded-full bg-gradient-to-r from-purple-600 to-pink-600 text-white"
            >
                Open AI Task Suggestions
            </Button>
        </div>
        <Card class="p-5">
            <div class="flex items-end justify-between">
                <TaskTabs
                    :tabs="availableTabs"
                    :active-tab="activeTab"
                    @update:active-tab="handleTabChange"
                />
                <div class="flex gap-2 pb-1.5">
                    <Button
                        variant="primary"
                        size="sm"
                        leading-icon="mdi:account-group"
                        class="rounded-full bg-gradient-to-r from-purple-600 to-pink-600 text-white"
                        @click="navigateToTeamManagement"
                    >
                        Team Management
                    </Button>
                    <AddTaskModal :event-slug="eventSlug" @created="handleTaskCreated">
                        <Button variant="primary" size="sm" leading-icon="mdi:plus" class="rounded-full bg-accent"> Create </Button>
                    </AddTaskModal>
                    <Button variant="primary" size="sm" leading-icon="mdi:lock-outline" icon-only class="rounded-full bg-gray-300" />
                </div>
            </div>

            <div v-if="isLoadingTasks" class="flex items-center justify-center py-10">
                <div class="text-gray-500">Loading tasks...</div>
            </div>

            <TaskTable v-else :tasks="currentTasks" :columns="organizationTaskColumns" />

            <div v-if="!isLoadingTasks && currentTasks.length === 0" class="py-10 text-center text-gray-500">
                <p>No tasks found for this {{ activeTab === 'all' ? 'event' : 'team' }}.</p>
                <p class="mt-2 text-sm">Click "Create" to add your first task.</p>
            </div>
        </Card>
    </div>
</template>
