<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import ApproverStatusBadge from '@/components/ui/ApproverStatusBadge.vue';
import TaskDetailModal from '@/components/features/organiser/TaskDetailModal.vue';
import type { TableColumn } from '@/types/table';
import { Task, TaskPriority, TaskStatus } from '@/types/task';
import { Icon } from '@iconify/vue';
import { computed, ref } from 'vue';

interface Props {
    tasks: Task[];
    columns: TableColumn[];
}

const props = defineProps<Props>();
const emit = defineEmits<{
    'task-updated': [];
}>();

// Map TableColumn to UTable column format (NuxtUI v4 uses accessorKey)
const tableColumns = computed(() =>
    props.columns
        .filter((col) => !col.hidden)
        .map((col) => ({
            accessorKey: col.key,
            id: col.key,
            header: col.label,
            enableSorting: col.sortable,
        })),
);

// Status sort toggle
const statusSortActive = ref(false);
// Due date sort toggle
const dueSortActive = ref(false);

// Task detail modal
const isTaskDetailOpen = ref(false);
const selectedTask = ref<Task | null>(null);

const statusOrder: Record<string, number> = {
    [TaskStatus.Waiting]: 0,
    [TaskStatus.Doing]: 1,
    [TaskStatus.Revise]: 2,
    [TaskStatus.Approved]: 3,
    [TaskStatus.Done]: 4,
    [TaskStatus.Cancelled]: 5,
};

const dueDateToSortValue = (dueDate: string): number => {
    const lower = dueDate.toLowerCase();
    if (lower === 'yesterday') return 0;
    if (lower.startsWith('today')) return 1;
    if (lower === 'tomorrow') return 2;

    // "DD/MM/YYYY" format
    const slashMatch = dueDate.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
    if (slashMatch) {
        return new Date(+slashMatch[3], +slashMatch[2] - 1, +slashMatch[1]).getTime();
    }

    // "D Month" format
    const monthMatch = dueDate.match(/^(\d{1,2})\s+(\w+)$/);
    if (monthMatch) {
        const parsed = new Date(`${monthMatch[2]} ${monthMatch[1]}, ${new Date().getFullYear()}`);
        if (!isNaN(parsed.getTime())) return parsed.getTime();
    }

    return Number.MAX_SAFE_INTEGER;
};

const toggleDueSort = (): void => {
    dueSortActive.value = !dueSortActive.value;
    if (dueSortActive.value) statusSortActive.value = false;
};

const toggleStatusSort = (): void => {
    statusSortActive.value = !statusSortActive.value;
    if (statusSortActive.value) dueSortActive.value = false;
};

const sortedTasks = computed(() => {
    if (dueSortActive.value) {
        return [...props.tasks].sort((a, b) => dueDateToSortValue(a.dueDate) - dueDateToSortValue(b.dueDate));
    }
    if (statusSortActive.value) {
        return [...props.tasks].sort((a, b) => (statusOrder[a.status] ?? 99) - (statusOrder[b.status] ?? 99));
    }
    return props.tasks;
});

// Check if due date is overdue (show in red)
const isOverdue = (dueDate: string): boolean => {
    const lower = dueDate.toLowerCase();
    if (lower === 'yesterday') return true;
    if (lower.includes('am') || lower.includes('pm')) {
        return true;
    }
    return false;
};

// Priority flag color mapping
const priorityColor = (priority: string | TaskPriority): string => {
    const priorityLower = typeof priority === 'string' ? priority.toLowerCase() : '';

    if (priority === TaskPriority.High || priorityLower === 'high' || priorityLower === 'urgent') {
        return '#CA471E';
    }
    if (priority === TaskPriority.Medium || priorityLower === 'medium') {
        return '#F2B13A';
    }
    if (priority === TaskPriority.Low || priorityLower === 'low') {
        return '#36C1AA';
    }
    return '#B9B8C6';
};

// Open task detail modal
const openTaskDetail = (task: Task) => {
    console.log('========== OPENING TASK ==========');
    console.log('Task Object:', JSON.stringify(task, null, 2));
    console.log('Has event_slug:', !!task.event_slug);
    console.log('Has id:', !!task.id);
    console.log('==================================');
    selectedTask.value = task;
    isTaskDetailOpen.value = true;
};

// Handle task updated event
const handleTaskUpdated = () => {
    // Emit event to parent to refresh task list
    emit('task-updated');
};
</script>

<template>
    <div class="overflow-hidden">
        <UTable
            :data="sortedTasks"
            :columns="tableColumns"
            :ui="{
                base: 'w-full',
                thead: 'bg-primary',
                tbody: '',
                tr: 'h-[48px]',
                th: 'text-white font-normal text-[16px] px-[10px] py-[8px] last:rounded-tr-[10px]',
                td: 'px-[10px] py-0 text-[14px]',
            }"
        >
            <!-- Due Date header with sort toggle -->
            <template #dueDate-header>
                <button
                    class="flex items-center gap-1 text-white"
                    @click="toggleDueSort"
                >
                    <span>Due</span>
                    <Icon
                        icon="mdi:arrow-down-wide-narrow"
                        class="h-[18px] w-[18px] transition-opacity"
                        :class="dueSortActive ? 'opacity-100' : 'opacity-50'"
                    />
                </button>
            </template>

            <!-- Status header with sort toggle -->
            <template #status-header>
                <button
                    class="flex items-center gap-1 text-white"
                    @click="toggleStatusSort"
                >
                    <span>Status</span>
                    <Icon
                        icon="mdi:arrow-down-wide-narrow"
                        class="h-[18px] w-[18px] transition-opacity"
                        :class="statusSortActive ? 'opacity-100' : 'opacity-50'"
                    />
                </button>
            </template>

            <!-- Priority header with sort toggle -->
            <template #priority-header>
                <button class="flex items-center gap-1 text-white">
                    <span>Priority</span>
                    <Icon
                        icon="mdi:arrow-down-wide-narrow"
                        class="h-[18px] w-[18px] opacity-50"
                    />
                </button>
            </template>

            <!-- Team header with sort toggle -->
            <template #team-header>
                <button class="flex items-center gap-1 text-white">
                    <span>Team</span>
                    <Icon
                        icon="mdi:arrow-down-wide-narrow"
                        class="h-[18px] w-[18px] opacity-50"
                    />
                </button>
            </template>

            <!-- Due Date column -->
            <template #dueDate-cell="{ row }">
                <span :class="['text-[16px] font-light', isOverdue(row.original.dueDate) ? 'text-[#CA471E]' : 'text-black']">
                    {{ row.original.dueDate }}
                </span>
            </template>

            <!-- Status column with Approver-specific labels -->
            <template #status-cell="{ row }">
                <ApproverStatusBadge :status="row.original.status" />
            </template>

            <!-- Task/Description column -->
            <template #description-cell="{ row }">
                <span class="block max-w-full truncate text-[16px] font-light text-black" :title="row.original.description">
                    {{ row.original.description || row.original.title }}
                </span>
            </template>

            <!-- Priority column with just the flag -->
            <template #priority-cell="{ row }">
                <div class="flex items-center justify-center">
                    <Icon
                        icon="mdi:flag"
                        class="h-5 w-5"
                        :style="{ color: priorityColor(row.original.priority) }"
                    />
                </div>
            </template>

            <!-- Team column -->
            <template #team-cell="{ row }">
                <span class="text-[14px] font-light text-black">
                    {{ row.original.team_name || '-' }}
                </span>
            </template>

            <!-- File count column -->
            <template #fileCount-cell="{ row }">
                <div class="flex items-center justify-center">
                    <div v-if="row.original.fileCount > 0" class="flex items-center gap-1 rounded-full bg-gray-200 px-2 py-1 text-xs text-gray-600">
                        <Icon icon="mdi:paperclip" class="h-4 w-4" />
                        <span>{{ row.original.fileCount }}</span>
                    </div>
                    <div v-else class="flex items-center gap-1 rounded-full bg-gray-200 px-2 py-1 text-xs text-gray-400">
                        <Icon icon="mdi:paperclip" class="h-4 w-4" />
                        <span>0</span>
                    </div>
                </div>
            </template>

            <!-- Comment count column -->
            <template #commentCount-cell="{ row }">
                <div class="flex items-center justify-center">
                    <div v-if="row.original.commentCount > 0" class="flex items-center gap-1 rounded-full bg-gray-200 px-2 py-1 text-xs text-gray-600">
                        <Icon icon="mdi:comment-outline" class="h-4 w-4" />
                        <span>{{ row.original.commentCount }}</span>
                    </div>
                    <div v-else class="flex items-center gap-1 rounded-full bg-gray-200 px-2 py-1 text-xs text-gray-400">
                        <Icon icon="mdi:comment-outline" class="h-4 w-4" />
                        <span>0</span>
                    </div>
                </div>
            </template>

            <!-- Actions column -->
            <template #actions-cell="{ row }">
                <div class="flex items-center justify-center">
                    <!-- Open button -->
                    <Button
                        variant="primary"
                        size="sm"
                        class="rounded-full bg-primary font-normal px-6"
                        @click="openTaskDetail(row.original)"
                    >
                        Open
                    </Button>
                </div>
            </template>
        </UTable>

        <!-- Empty State -->
        <div v-if="tasks.length === 0" class="rounded-b-[10px] bg-white px-[10px] py-12 text-center text-gray-500">
            <Icon icon="mdi:clipboard-text-outline" class="mx-auto h-12 w-12 text-gray-300" />
            <p class="mt-2 text-sm">No tasks available</p>
        </div>

        <!-- Task Detail Modal -->
        <TaskDetailModal
            v-if="selectedTask"
            :open="isTaskDetailOpen"
            :task="selectedTask"
            :is-approver-view="true"
            @close="isTaskDetailOpen = false"
            @task-updated="handleTaskUpdated"
        />
    </div>
</template>
