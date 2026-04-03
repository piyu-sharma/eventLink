<script setup lang="ts">
import ApproverTaskTable from '@/components/features/organiser/ApproverTaskTable.vue';
import TaskTabs from '@/components/features/organiser/TaskTabs.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import ApproverAddTaskModal from '@/components/features/organiser/ApproverAddTaskModal.vue';
import { approverTaskColumns } from '@/utils/tableColumns';
import { computed, onMounted, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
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
    event_name?: string;
    event_slug?: string; // Required for approver view to update tasks
    owners?: TaskOwner[];
    owner?: TaskOwner | null;
    assigned_members?: TaskOwner[];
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
const addTaskModalRef = ref<InstanceType<typeof ApproverAddTaskModal> | null>(null);

const organizationSlug = computed(() => (page.props as any).organization?.slug || '');

// Get unique teams from tasks - check all assigned members
const teamsWithTasks = computed(() => {
    const teamMap = new Map<string, Team>();

    tasks.value.forEach((task) => {
        // FIRST: Add task's direct team (primary and most reliable)
        if (task.team_id && task.team_name) {
            teamMap.set(task.team_id, {
                id: task.team_id,
                name: task.team_name,
            });
        }

        // SECOND: Add teams from assigned members (fallback)
        if (task.assigned_members && task.assigned_members.length > 0) {
            task.assigned_members.forEach((member) => {
                if (member.team_id && member.team && !teamMap.has(member.team_id)) {
                    teamMap.set(member.team_id, {
                        id: member.team_id,
                        name: member.team,
                    });
                }
            });
        }
    });

    console.log('Teams with tasks:', Array.from(teamMap.values()));
    return Array.from(teamMap.values());
});

// All available tabs: team tabs + "All Tasks"
const availableTabs = computed(() => {
    return [
        ...teamsWithTasks.value.map((team) => ({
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

    return tasks.value.filter((task) => {
        // FIRST: Check task's direct team_id (most reliable)
        if (task.team_id === activeTab.value) {
            return true;
        }

        // SECOND: Check if any assigned member belongs to the active team (fallback)
        if (task.assigned_members && task.assigned_members.length > 0) {
            return task.assigned_members.some((member) => member.team_id === activeTab.value);
        }

        return false;
    });
});

const loadTasks = async () => {
    if (!organizationSlug.value) {
        console.error('Missing organization slug');
        return;
    }

    try {
        isLoadingTasks.value = true;
        const url = `/org/${organizationSlug.value}/approver/tasks`;
        console.log('Loading approver tasks from:', url);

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

            return {
                id: apiTask.id,
                title: apiTask.title,
                description: apiTask.description,
                status: apiTask.status,
                priority: apiTask.priority,
                stage: apiTask.stage,
                category: apiTask.category,
                event_name: apiTask.event_name,
                event_slug: apiTask.event_slug,
                owner: apiTask.owner,
                owners: apiTask.assigned_members || [],
                assigned_members: apiTask.assigned_members || [],
                team_id: apiTask.team_id,
                team_name: apiTask.team_name,
                dueDate,
                plan_end_date: apiTask.plan_end_date,
                created_at: apiTask.created_at,
                fileCount: 0,
                commentCount: 0,
            };
        });

        console.log('Loaded approver tasks:', tasks.value.length);
        console.log('Sample task data:', tasks.value[0]);
    } catch (error) {
        console.error('Error loading approver tasks:', error);
    } finally {
        isLoadingTasks.value = false;
    }
};

onMounted(() => {
    loadTasks();
});

const handleAddTask = () => {
    addTaskModalRef.value?.openModal();
};

const handleTaskCreated = () => {
    // Reload tasks when a new task is created
    loadTasks();
};

const handleTaskUpdated = () => {
    // Reload tasks when a task is updated
    loadTasks();
};
</script>

<template>
    <Card>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-semibold text-black">Task Tracker</h2>
                    <p class="text-sm text-gray-500">
                        Review and manage all tasks across events
                        <span v-if="activeTab !== 'all'" class="ml-2 font-medium text-primary">
                            ({{ currentTasks.length }} tasks in {{ availableTabs.find(t => t.id === activeTab)?.label }})
                        </span>
                        <span v-else class="ml-2 font-medium text-primary">
                            ({{ currentTasks.length }} total tasks)
                        </span>
                    </p>
                </div>
            </div>
        </template>

        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <TaskTabs :active-tab="activeTab" :tabs="availableTabs" @update:active-tab="activeTab = $event" />
                <Button
                    leading-icon="mdi:plus"
                    variant="primary"
                    class="bg-eventlink"
                    @click="handleAddTask"
                >
                    Add Task
                </Button>
            </div>

            <div v-if="isLoadingTasks" class="py-12 text-center">
                <div class="inline-block h-8 w-8 animate-spin rounded-full border-4 border-gray-200 border-t-primary"></div>
                <p class="mt-2 text-sm text-gray-500">Loading tasks...</p>
            </div>

            <div v-else-if="currentTasks.length === 0" class="py-12 text-center">
                <p class="text-gray-500">No tasks found</p>
            </div>

            <ApproverTaskTable
                v-else
                :tasks="currentTasks"
                :columns="approverTaskColumns"
                @task-updated="handleTaskUpdated"
            />
        </div>
    </Card>

    <ApproverAddTaskModal ref="addTaskModalRef" @created="handleTaskCreated" />
</template>
