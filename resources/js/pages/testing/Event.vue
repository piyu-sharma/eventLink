<script setup lang="ts">
import AddTaskModal from '@/components/features/organiser/AddTaskModal.vue';
import AITaskSuggestionsPanel from '@/components/features/organiser/AITaskSuggestionsPanel.vue';
import EventDetails from '@/components/features/organiser/EventDetails.vue';
import TaskTable from '@/components/features/organiser/TaskTable.vue';
import TaskTabs from '@/components/features/organiser/TaskTabs.vue';
import WorkspacesSection from '@/components/features/organiser/WorkspacesSection.vue';
import IconButton from '@/components/ui/IconButton.vue';
import Pagination from '@/components/ui/Pagination.vue';
import OrganiserLayout from '@/layouts/OrganiserLayout.vue';
import type { TableColumn } from '@/types/table';
import { Task, TaskCategory, TaskStage, TaskStatus } from '@/types/task';
import { Icon } from '@iconify/vue';
import { ref } from 'vue';

// Pagination state
const currentPage = ref(1);
const totalPages = 5;

interface TaskFormData {
    assignedTo: string;
    stage: TaskStage;
    milestone: string;
    priority: 'high' | 'medium' | 'low' | null;
    description: string;
    dueDate: string;
}

// Event Details Data
const eventData = {
    name: 'Event Name 2025',
    description:
        'งานแสดงสินค้า บริการ สำหรับสัตว์เลี้ยง งานแรกของไทย ที่ได้รับความนิยมจาก ผู้แสดงสินค้าและผู้เข้าชมงานมากกว่า 20 ปี พร้อมด้วยกิจกรรมที่ตอบสนอง ต่อไลฟสไตล์ของสัตว์เลี้้ยงและผู้รักสัตว์เลี้ยงโดยภายในงานได้รวบรวมสินค้า อย่าง อุปกรณ์ อาหารเสริม แชมพู เสื้อผ้า เครื่องประดับ โรงแรม โรงพยาบาล และอื่นๆ',
    startDate: '29 SEP 25',
    startTime: 'Tuesday, 8:00 am',
    endDate: '15 OCT 25',
    endTime: 'Saturday, 7:00 pm',
    location: '3rd Floor The Street Shopping Mall',
    coverImage: '/storage/defaults/event-cover.png',
    involvementTypes: ['Conference', 'Exhibition'],
    team: [
        'https://ui-avatars.com/api/?name=User+1&background=random',
        'https://ui-avatars.com/api/?name=User+2&background=random',
        'https://ui-avatars.com/api/?name=User+3&background=random',
        'https://ui-avatars.com/api/?name=User+4&background=random',
        'https://ui-avatars.com/api/?name=User+5&background=random',
        'https://ui-avatars.com/api/?name=User+6&background=random',
    ],
    contactLinks: [
        { platform: 'facebook', link: 'https://facebook.com' },
        { platform: 'linkedin', link: 'https://linkedin.com' },
        { platform: 'instagram', link: 'https://instagram.com' },
        { platform: 'twitter', link: 'https://twitter.com' },
        { platform: 'google', link: 'https://google.com' },
        { platform: 'whatsapp', link: 'https://whatsapp.com' },
    ],
};

// Task Tracker Data
const activeTab = ref<TaskCategory>(TaskCategory.MainTasks);
const isAIPanelOpen = ref(false);

interface SuggestedTask {
    time: string;
    milestone: string;
    description: string;
}

const taskColumns: TableColumn[] = [
    { key: 'order', label: '-', sortable: false, width: 'w-[30px]' },
    { key: 'stage', label: 'Stage', sortable: true, width: 'w-[100px]' },
    { key: 'dueDate', label: 'Due Date', sortable: true, width: 'w-[100px]' },
    { key: 'description', label: 'Task', sortable: true, width: 'flex-1' },
    { key: 'status', label: 'Status', sortable: true, width: 'w-[90px]' },
    { key: 'category', label: 'Milestone', sortable: true, width: 'w-[100px]' },
    { key: 'actions', label: 'View in Full', sortable: false, width: 'w-[180px]' },
    { key: 'owners', label: 'Doers', sortable: false, width: 'w-[100px]' },
];

const tasks = ref<Task[]>([
    {
        id: '1',
        order: 1,
        stage: TaskStage.PreEvent,
        category: '#schedules',
        description: 'Choose a suitable date and create a compelling theme to generate interest',
        status: TaskStatus.Revising,
        dueDate: 'Yesterday',
        taskCategory: TaskCategory.MainTasks,
        fileCount: 8,
        commentCount: 48,
        milestone: '#schedules',
        owners: [
            { id: '1', name: 'User 1', avatar: 'https://ui-avatars.com/api/?name=User+1&background=random' },
            { id: '2', name: 'User 2', avatar: 'https://ui-avatars.com/api/?name=User+2&background=random' },
            { id: '3', name: 'User 3', avatar: 'https://ui-avatars.com/api/?name=User+3&background=random' },
            { id: '4', name: 'User 4', avatar: 'https://ui-avatars.com/api/?name=User+4&background=random' },
        ],
    },
    {
        id: '2',
        order: 2,
        stage: TaskStage.PreEvent,
        category: '#budgeting',
        description: 'Allocate funds for all expenses, including venue, marketing, catering, and flower decorations',
        status: TaskStatus.Doing,
        dueDate: '11:00 am',
        taskCategory: TaskCategory.MainTasks,
        fileCount: 2,
        commentCount: 12,
        milestone: '#budgeting',
        owners: [
            { id: '1', name: 'User 1', avatar: 'https://ui-avatars.com/api/?name=User+1&background=random' },
            { id: '2', name: 'User 2', avatar: 'https://ui-avatars.com/api/?name=User+2&background=random' },
            { id: '3', name: 'User 3', avatar: 'https://ui-avatars.com/api/?name=User+3&background=random' },
        ],
    },
    {
        id: '3',
        order: 3,
        stage: TaskStage.MidEvent,
        category: '#venue',
        description: "Select and book a venue that fits the event's size, brand, and budget",
        status: TaskStatus.Doing,
        dueDate: '2:00 pm',
        taskCategory: TaskCategory.MainTasks,
        fileCount: 2,
        commentCount: 8,
        milestone: '#venue',
        owners: [
            { id: '1', name: 'User 1', avatar: 'https://ui-avatars.com/api/?name=User+1&background=random' },
            { id: '2', name: 'User 2', avatar: 'https://ui-avatars.com/api/?name=User+2&background=random' },
        ],
    },
    {
        id: '4',
        order: 4,
        stage: TaskStage.PreEvent,
        category: '#legal',
        description: 'Obtain necessary permits and licenses: Ensure all legal requirements are met',
        status: TaskStatus.Doing,
        dueDate: '2:00 pm',
        taskCategory: TaskCategory.MainTasks,
        fileCount: 0,
        commentCount: 0,
        milestone: '#legal',
        owners: [
            { id: '1', name: 'User 1', avatar: 'https://ui-avatars.com/api/?name=User+1&background=random' },
            { id: '2', name: 'User 2', avatar: 'https://ui-avatars.com/api/?name=User+2&background=random' },
        ],
    },
    {
        id: '5',
        order: 5,
        stage: TaskStage.PreEvent,
        category: '#schedules',
        description: 'Create an event agenda/program: Outline the schedule, sessions, speakers, and sponsors',
        status: TaskStatus.Waiting,
        dueDate: 'Tomorrow',
        taskCategory: TaskCategory.MainTasks,
        fileCount: 0,
        commentCount: 0,
        milestone: '#schedules',
        owners: [],
    },
    {
        id: '6',
        order: 6,
        stage: TaskStage.PostEvent,
        category: '#venue',
        description: "Select and book a venue that fits the event's size, brand, and budget",
        status: TaskStatus.Waiting,
        dueDate: '5 August',
        taskCategory: TaskCategory.MainTasks,
        fileCount: 0,
        commentCount: 2,
        milestone: '#venue',
        owners: [],
    },
    {
        id: '7',
        order: 7,
        stage: TaskStage.PostEvent,
        category: '#venue',
        description: "Select and book a venue that fits the event's size, brand, and budget",
        status: TaskStatus.Success,
        dueDate: '11 August',
        taskCategory: TaskCategory.MainTasks,
        fileCount: 0,
        commentCount: 0,
        milestone: '#venue',
        owners: [
            { id: '1', name: 'User 1', avatar: 'https://ui-avatars.com/api/?name=User+1&background=random' },
            { id: '2', name: 'User 2', avatar: 'https://ui-avatars.com/api/?name=User+2&background=random' },
            { id: '4', name: 'User 4', avatar: 'https://ui-avatars.com/api/?name=User+4&background=random' },
        ],
    },
    {
        id: '8',
        order: 8,
        stage: TaskStage.PreEvent,
        category: '#schedules',
        description: 'Create an event agenda/program: Outline the schedule, sessions, speakers, and sponsors',
        status: TaskStatus.Canceled,
        dueDate: '01/08/2025',
        taskCategory: TaskCategory.MainTasks,
        fileCount: 8,
        commentCount: 44,
        milestone: '#schedules',
        owners: [
            { id: '1', name: 'User 1', avatar: 'https://ui-avatars.com/api/?name=User+1&background=random' },
            { id: '2', name: 'User 2', avatar: 'https://ui-avatars.com/api/?name=User+2&background=random' },
        ],
    },
]);

const handleCreateTask = (formData: TaskFormData): void => {
    const newTask: Task = {
        id: String(tasks.value.length + 1),
        order: tasks.value.length + 1,
        stage: formData.stage,
        category: formData.milestone || '#general',
        description: formData.description,
        status: TaskStatus.Waiting,
        dueDate: formData.dueDate || 'TBD',
        taskCategory: TaskCategory.MainTasks,
        fileCount: 0,
        commentCount: 0,
        milestone: formData.milestone || '#general',
        owners: [],
    };
    tasks.value.push(newTask);
};

const handleAddAISuggestedTask = (suggestedTask: SuggestedTask): void => {
    const newTask: Task = {
        id: String(tasks.value.length + 1),
        order: tasks.value.length + 1,
        stage: TaskStage.PreEvent,
        category: suggestedTask.milestone,
        description: suggestedTask.description,
        status: TaskStatus.Waiting,
        dueDate: suggestedTask.time,
        taskCategory: TaskCategory.MainTasks,
        fileCount: 0,
        commentCount: 0,
        milestone: suggestedTask.milestone,
        owners: [],
    };
    tasks.value.push(newTask);
};

// Workspaces Data
const callAlert = {
    alertCount: 1,
    message: "You've been called to view the assignment: ",
    linkText: 'Choose a suitable date and create a compelling...',
    timestamp: 'Today, 2:23 pm',
    author: 'Airada S.',
};

const teamDriveFolders = [
    { name: 'SCHEDULES', link: '#' },
    { name: 'BUDGETING', link: '#' },
    { name: 'VENUE', link: '#' },
    { name: 'LEGAL', link: '#' },
];
</script>

<template>
    <OrganiserLayout>
        <!-- Event Details Section -->
        <EventDetails v-bind="eventData" />

        <!-- Task Tracker Section -->
        <section class="mt-10">
            <!-- Header -->
            <div class="flex items-center justify-between py-10">
                <h2 class="text-2xl text-black">Task Tracker</h2>
                <!-- <button
                    class="flex items-center gap-2.5 rounded-[18px] px-2.5 py-1.5 transition-opacity hover:opacity-90"
                    :class="isAIPanelOpen ? 'bg-[#B9B8C6] text-white' : 'bg-eventlink text-white'"
                    @click="isAIPanelOpen = !isAIPanelOpen"
                >
                    <Icon :icon="isAIPanelOpen ? 'mdi:close' : 'mdi:auto-fix'" class="h-6 w-6" />
                    <span>{{ isAIPanelOpen ? 'Close AI Helper' : 'AI Task Suggestions' }}</span>
                </button> -->
            </div>

            <!-- AI Task Suggestions Panel -->
            <AITaskSuggestionsPanel v-if="isAIPanelOpen" class="mb-5" @add-task="handleAddAISuggestedTask" />

            <!-- Task Table Card -->
            <div class="rounded-[20px] bg-white p-5 shadow-[0px_5px_25px_0px_rgba(0,0,0,0.3)]">
                <!-- Tabs and Actions Row -->
                <div class="flex items-end justify-between">
                    <TaskTabs :active-tab="activeTab" @update:active-tab="activeTab = $event" />
                    <div class="flex items-center gap-2 pb-1">
                        <AddTaskModal @create="handleCreateTask">
                            <IconButton icon="mdi:pencil" label="Add" color="accent" />
                        </AddTaskModal>
                        <IconButton icon="mdi:pencil" label="Edit" color="muted" />
                        <IconButton icon="mdi:share-variant" color="accent" />
                        <Icon icon="mdi:lock-open-outline" class="h-6 w-6 text-muted" />
                    </div>
                </div>

                <!-- Task Table -->
                <TaskTable :tasks="tasks" :columns="taskColumns" />

                <!-- Pagination -->
                <Pagination v-model:current-page="currentPage" :total-pages="totalPages" />
            </div>
        </section>

        <!-- Workspaces Section -->
        <WorkspacesSection :call-alert="callAlert" :folders="teamDriveFolders" />
    </OrganiserLayout>
</template>
