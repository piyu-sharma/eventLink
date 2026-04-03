<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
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
    selectedTask.value = task;
    isTaskDetailOpen.value = true;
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

            <!-- Category header with sort toggle -->
            <template #category-header>
                <button class="flex items-center gap-1 text-white">
                    <span>Category</span>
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

            <!-- Status column -->
            <template #status-cell="{ row }">
                <StatusBadge :status="row.original.status" />
            </template>

            <!-- Category column with # prefix -->
            <template #category-cell="{ row }">
                <span class="text-[14px] font-light text-gray-700">
                    {{ row.original.category ? `#${row.original.category}` : '-' }}
                </span>
            </template>

            <!-- Task/Description column -->
            <template #description-cell="{ row }">
                <span class="block max-w-full truncate text-[16px] font-light text-black" :title="row.original.description">
                    {{ row.original.description || row.original.title }}
                </span>
            </template>

            <!-- Assigned To column with avatars -->
            <template #assignedTo-cell="{ row }">
                <div class="flex items-center -space-x-2">
                    <div
                        v-for="(owner, index) in (row.original.owners || []).slice(0, 4)"
                        :key="owner.id"
                        class="relative"
                        :style="{ zIndex: 10 - index }"
                    >
                        <img
                            v-if="owner.avatar"
                            :src="owner.avatar"
                            :alt="owner.name"
                            :title="owner.name"
                            class="h-8 w-8 rounded-full border-2 border-white object-cover"
                        />
                        <div
                            v-else
                            :title="owner.name"
                            class="flex h-8 w-8 items-center justify-center rounded-full border-2 border-white bg-primary text-xs font-medium text-white"
                        >
                            {{ owner.name.charAt(0).toUpperCase() }}
                        </div>
                    </div>
                    <div
                        v-if="(row.original.owners || []).length > 4"
                        class="flex h-8 w-8 items-center justify-center rounded-full border-2 border-white bg-gray-300 text-xs font-medium text-gray-600"
                        :title="`+${(row.original.owners || []).length - 4} more`"
                    >
                        +{{ (row.original.owners || []).length - 4 }}
                    </div>
                </div>
            </template>

            <!-- Priority column with file/comment counts and priority badge -->
            <template #priority-cell="{ row }">
                <div class="flex items-center justify-center gap-2">
                    <!-- File count -->
                    <div v-if="row.original.fileCount > 0" class="flex items-center gap-1 rounded-full bg-gray-200 px-2 py-1 text-xs text-gray-600">
                        <Icon icon="mdi:paperclip" class="h-4 w-4" />
                        <span>{{ row.original.fileCount }}</span>
                    </div>

                    <!-- Comment count -->
                    <div v-if="row.original.commentCount > 0" class="flex items-center gap-1 rounded-full bg-gray-200 px-2 py-1 text-xs text-gray-600">
                        <Icon icon="mdi:comment-outline" class="h-4 w-4" />
                        <span>{{ row.original.commentCount }}</span>
                    </div>

                    <!-- Priority flag -->
                    <Icon
                        icon="mdi:flag"
                        class="h-5 w-5"
                        :style="{ color: priorityColor(row.original.priority) }"
                    />
                </div>
            </template>

            <!-- Actions column -->
            <template #actions-cell="{ row }">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-[5px]">
                        <!-- File count pill -->
                        <Button variant="primary" size="sm" leading-icon="mdi:paperclip" class="rounded-full bg-disabled font-normal">
                            {{ row.original.fileCount }}
                        </Button>

                        <!-- Comment count pill -->
                        <Button variant="primary" size="sm" leading-icon="mdi:comment" class="rounded-full bg-disabled font-normal">
                            {{ row.original.commentCount }}
                        </Button>
                    </div>

                    <!-- Open button -->
                    <Button
                        variant="primary"
                        size="sm"
                        :class="[
                            'rounded-full font-normal',
                            row.original.status === TaskStatus.Waiting ||
                            row.original.status === TaskStatus.Done ||
                            row.original.status === TaskStatus.Approved ||
                            row.original.status === TaskStatus.Cancelled
                                ? 'bg-primary'
                                : 'bg-eventlink',
                        ]"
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
            <p class="mt-2 text-sm">No tasks found for this category.</p>
        </div>

        <!-- Task Detail Modal -->
        <TaskDetailModal
            v-model:open="isTaskDetailOpen"
            :task="selectedTask"
        />
    </div>
</template>

<style scoped>
:deep(table) {
    table-layout: fixed;
    width: 100%;
    overflow: hidden;
}

/* Column widths: Due | Status | Category | Task | Assigned to | Priority | Actions */
:deep(th:nth-child(1)),
:deep(td:nth-child(1)) {
    width: 120px;
} /* Due */
:deep(th:nth-child(2)),
:deep(td:nth-child(2)) {
    width: 120px;
} /* Status */
:deep(th:nth-child(3)),
:deep(td:nth-child(3)) {
    width: 140px;
} /* Category */
:deep(th:nth-child(4)),
:deep(td:nth-child(4)) {
    width: auto;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
} /* Task - fills remaining space */
:deep(th:nth-child(5)),
:deep(td:nth-child(5)) {
    width: 140px;
} /* Assigned to */
:deep(th:nth-child(6)),
:deep(td:nth-child(6)) {
    width: 180px;
} /* Priority with counts */
:deep(th:nth-child(7)),
:deep(td:nth-child(7)) {
    width: 200px;
} /* Actions */

:deep(tbody td),
:deep(tbody tr),
:deep(tbody tr td) {
    border: none !important;
    border-bottom: none !important;
    border-top: none !important;
    box-shadow: none !important;
}
:deep(tbody tr:nth-child(odd)) {
    background-color: #ffffff;
}
:deep(tbody tr:nth-child(even)) {
    background-color: #F6FAFF;
}
:deep(tbody tr:last-child td:first-child) {
    border-bottom-left-radius: 10px;
}
:deep(tbody tr:last-child td:last-child) {
    border-bottom-right-radius: 10px;
}
</style>
