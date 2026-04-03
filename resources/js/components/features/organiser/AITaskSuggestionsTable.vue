<script setup lang="ts">
import { Icon } from '@iconify/vue';
import { computed } from 'vue';

interface SuggestedTask {
    id: number;
    time: string;
    milestone: string;
    description: string;
}

const emit = defineEmits<{
    addTask: [task: SuggestedTask];
}>();

const suggestedTasks: SuggestedTask[] = [
    {
        id: 1,
        time: '10 Days',
        milestone: '#schedules',
        description: 'Choose a suitable date and create a compelling theme to generate visitor interests.',
    },
    {
        id: 2,
        time: '2 Days',
        milestone: '#budgeting',
        description: 'Allocate funds for all expenses, including venue, marketing, catering, and in-kind sponsoring pre-payments.',
    },
    {
        id: 3,
        time: '12 Days',
        milestone: '#venue',
        description: "Select and book a venue that fits the event's size, brand, and budget.",
    },
    {
        id: 4,
        time: '25 Days',
        milestone: '#venue',
        description: 'Check venue for technical and decoration clearing before the actual event starts (on the day of the event).',
    },
    {
        id: 5,
        time: '28 Days',
        milestone: '#venue',
        description: 'Install onsite survey QRs at the event exit.',
    },
];

const columns = computed(() => [
    {
        accessorKey: 'add',
        id: 'add',
        header: '-',
        enableSorting: false,
    },
    {
        accessorKey: 'time',
        id: 'time',
        header: 'Time',
        enableSorting: true,
    },
    {
        accessorKey: 'milestone',
        id: 'milestone',
        header: 'Milestone',
        enableSorting: true,
    },
    {
        accessorKey: 'description',
        id: 'description',
        header: 'Task',
        enableSorting: true,
    },
    {
        accessorKey: 'actions',
        id: 'actions',
        header: '',
        enableSorting: false,
    },
]);

const handleAddTask = (task: SuggestedTask): void => {
    emit('addTask', task);
};
</script>

<template>
    <div class="flex h-full flex-1 flex-col overflow-hidden bg-white">
        <!-- Table -->
        <div class="flex-1 overflow-y-auto">
            <UTable
                :data="suggestedTasks"
                :columns="columns"
                :ui="{
                    base: 'w-full',
                    thead: 'bg-[#4B2976]',
                    tbody: '',
                    tr: '',
                    th: 'text-white font-normal text-base px-2 py-3',
                    td: 'px-2 py-3 text-sm border-b border-[#F0F0F0]',
                }"
            >
                <!-- Add button column header (collapse indicator) -->
                <template #add-header>
                    <span class="text-lg text-white">-</span>
                </template>

                <!-- Add button cell -->
                <template #add-cell="{ row }">
                    <button
                        type="button"
                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border-2 border-[#4B2976] text-[#4B2976] transition-colors hover:bg-[#4B2976] hover:text-white"
                        @click="handleAddTask(row.original)"
                    >
                        <Icon icon="mdi:plus" class="h-5 w-5" />
                    </button>
                </template>

                <!-- Time column header with sort icon -->
                <template #time-header>
                    <div class="flex items-center gap-1">
                        <span>Time</span>
                        <Icon icon="mdi:chevron-down" class="h-5 w-5 text-white" />
                    </div>
                </template>

                <!-- Time badge cell -->
                <template #time-cell="{ row }">
                    <span class="rounded-[10px] bg-[#4B2976] px-2 py-1 text-sm text-white">{{ row.original.time }}</span>
                </template>

                <!-- Milestone column header with sort icon -->
                <template #milestone-header>
                    <div class="flex items-center gap-1">
                        <span>Milestone</span>
                        <Icon icon="mdi:chevron-down" class="h-5 w-5 text-white" />
                    </div>
                </template>

                <!-- Milestone cell -->
                <template #milestone-cell="{ row }">
                    <span class="text-base text-[#777]">{{ row.original.milestone }}</span>
                </template>

                <!-- Task column header with sort icon -->
                <template #description-header>
                    <div class="flex items-center gap-1">
                        <span>Task</span>
                        <Icon icon="mdi:chevron-down" class="h-5 w-5 text-white" />
                    </div>
                </template>

                <!-- Task description cell -->
                <template #description-cell="{ row }">
                    <p class="text-base text-black">{{ row.original.description }}</p>
                </template>

                <!-- Actions column header (AI Button) -->
                <template #actions-header>
                    <button class="whitespace-nowrap rounded-[10px] bg-white px-3 py-1.5 text-sm text-[#4B2976]">AI for Operations Team</button>
                </template>

                <!-- Actions cell (empty) -->
                <template #actions-cell>
                    <!-- Empty cell for actions column -->
                </template>
            </UTable>
        </div>
    </div>
</template>

<style scoped>
:deep(table) {
    table-layout: fixed;
    width: 100%;
}

/* Column widths */
:deep(th:nth-child(1)),
:deep(td:nth-child(1)) {
    width: 40px;
} /* Add button */
:deep(th:nth-child(2)),
:deep(td:nth-child(2)) {
    width: 80px;
} /* Time */
:deep(th:nth-child(3)),
:deep(td:nth-child(3)) {
    width: 100px;
} /* Milestone */
:deep(th:nth-child(4)),
:deep(td:nth-child(4)) {
    width: auto;
} /* Task description - flexible */
:deep(th:nth-child(5)),
:deep(td:nth-child(5)) {
    width: 180px;
} /* Actions / AI Button */

/* First header cell rounded corner */
:deep(thead th:first-child) {
    border-top-left-radius: 0;
}
:deep(thead th:last-child) {
    border-top-right-radius: 20px;
}
</style>
