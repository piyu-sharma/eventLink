<script setup lang="ts">
import BaseModal from '@/components/ui/Modal/BaseModal.vue';
import Textarea from '@/components/ui/Textarea.vue';
import { Icon } from '@iconify/vue';
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import axios from 'axios';

interface Stage {
    id: string;
    name: string;
    color: string | null;
}

interface Member {
    id: string;
    name: string;
    email: string;
    team: string | null;
    team_id: string | null;
}

interface TaskCategory {
    id: string;
    name: string;
    color: string | null;
    icon: string | null;
}

interface FormData {
    stage_id: string;
    title: string;
    description: string;
    assigned_to: string[];
    task_category_id: string;
    task_category_name: string;
    priority: 'low' | 'medium' | 'high' | null;
    plan_end_date: string;
}

interface Props {
    eventId?: string;
    eventSlug?: string;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    created: [task: any];
}>();

const page = usePage();
const organizationSlug = computed(() => {
    const slug = (page.props as any).organization?.slug || '';
    console.log('Organization slug computed:', slug, page.props);
    return slug;
});

const initialFormState: FormData = {
    stage_id: '',
    title: '',
    description: '',
    assigned_to: [],
    task_category_id: '',
    task_category_name: '',
    priority: null,
    plan_end_date: '',
};

const form = reactive<FormData>({ ...initialFormState });
const isOpen = ref(false);
const isLoading = ref(false);
const stages = ref<Stage[]>([]);
const members = ref<Member[]>([]);
const categories = ref<TaskCategory[]>([]);

const loadFormData = async (): Promise<void> => {
    console.log('loadFormData called with:', {
        eventSlug: props.eventSlug,
        organizationSlug: organizationSlug.value,
        pageProps: page.props
    });

    if (!props.eventSlug || !organizationSlug.value) {
        console.error('Missing event slug or organization slug:', {
            eventSlug: props.eventSlug,
            organizationSlug: organizationSlug.value
        });
        alert('Missing event or organization information. Cannot load form data.');
        return;
    }

    try {
        isLoading.value = true;
        const url = `/org/${organizationSlug.value}/organiser/${props.eventSlug}/tasks/form-data`;
        console.log('Loading form data from:', url);
        console.log('Current window location:', window.location.href);

        const response = await axios.get(url);

        stages.value = response.data.stages || [];
        members.value = response.data.members || [];
        categories.value = response.data.categories || [];

        console.log('Form data loaded successfully:', {
            stages: stages.value.length,
            members: members.value.length,
            categories: categories.value.length,
            data: response.data
        });
    } catch (error: any) {
        console.error('Failed to load form data:', {
            error: error,
            message: error.message,
            response: error.response,
            status: error.response?.status,
            data: error.response?.data
        });
        alert(`Failed to load form data: ${error.message}\nURL: /org/${organizationSlug.value}/organiser/${props.eventSlug}/tasks/form-data`);
    } finally {
        isLoading.value = false;
    }
};

const resetForm = (): void => {
    form.stage_id = '';
    form.title = '';
    form.description = '';
    form.assigned_to = [];
    form.task_category_id = '';
    form.task_category_name = '';
    form.priority = null;
    form.plan_end_date = '';
};

const openModal = async (): Promise<void> => {
    isOpen.value = true;
    if (stages.value.length === 0) {
        await loadFormData();
    }
};

const handleCreate = async (): Promise<void> => {
    if (!props.eventSlug || !organizationSlug.value) return;

    try {
        isLoading.value = true;
        const response = await axios.post(
            `/org/${organizationSlug.value}/organiser/${props.eventSlug}/tasks`,
            form
        );

        console.log('Task creation response:', response.data);

        // If a new category was created, reload categories
        if (form.task_category_name && !form.task_category_id) {
            console.log('New category was created, reloading categories...');
            await loadFormData();
        }

        // Emit the full response data (contains task and team)
        emit('created', response.data);
        resetForm();
        isOpen.value = false;
    } catch (error: any) {
        console.error('Failed to create task:', error);
        alert(`Failed to create task: ${error.response?.data?.message || error.message}`);
    } finally {
        isLoading.value = false;
    }
};

const handleCancel = (): void => {
    resetForm();
    isOpen.value = false;
};

const setPriority = (priority: 'low' | 'medium' | 'high'): void => {
    form.priority = form.priority === priority ? null : priority;
};

const selectedMemberTeam = computed(() => {
    if (form.assigned_to.length === 0) return null;

    // Get the first selected member's team
    const member = members.value.find(m => m.id === form.assigned_to[0]);
    return member?.team || null;
});

const memberDropdownOpen = ref(false);
const memberDropdownRef = ref<HTMLElement | null>(null);
const categoryDropdownRef = ref<HTMLElement | null>(null);

const isMemberSelected = (memberId: string): boolean => {
    return form.assigned_to.includes(memberId);
};

const toggleMember = (memberId: string) => {
    const index = form.assigned_to.indexOf(memberId);
    if (index > -1) {
        // Remove member
        form.assigned_to.splice(index, 1);
    } else {
        // Add member
        form.assigned_to.push(memberId);
    }
};

const getSelectedMembersText = computed(() => {
    if (form.assigned_to.length === 0) {
        return 'Select members';
    }
    if (form.assigned_to.length === 1) {
        const member = members.value.find(m => m.id === form.assigned_to[0]);
        return member?.name || 'Unknown';
    }
    return `${form.assigned_to.length} members selected`;
});

const categoryInputFocused = ref(false);

const filteredCategories = computed(() => {
    if (!form.task_category_name) {
        return categories.value;
    }

    const searchTerm = form.task_category_name.toLowerCase();
    return categories.value.filter(cat =>
        cat.name.toLowerCase().includes(searchTerm)
    );
});

const handleCategorySelect = (category: TaskCategory) => {
    form.task_category_id = category.id;
    form.task_category_name = category.name;
    categoryInputFocused.value = false;
};

const handleCategoryInput = () => {
    // Clear category_id when user types (they might be creating a new one)
    form.task_category_id = '';

    // Check if typed value matches an existing category
    const exactMatch = categories.value.find(
        cat => cat.name.toLowerCase() === form.task_category_name.toLowerCase()
    );

    if (exactMatch) {
        form.task_category_id = exactMatch.id;
    }
};

// Click outside handler
const handleClickOutside = (event: MouseEvent) => {
    const target = event.target as HTMLElement;

    // Close member dropdown if clicking outside
    if (memberDropdownOpen.value && memberDropdownRef.value && !memberDropdownRef.value.contains(target)) {
        memberDropdownOpen.value = false;
    }

    // Close category dropdown if clicking outside
    if (categoryInputFocused.value && categoryDropdownRef.value && !categoryDropdownRef.value.contains(target)) {
        categoryInputFocused.value = false;
    }
};

onMounted(() => {
    document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside);
});
</script>

<template>
    <!-- Trigger slot -->
    <div @click="openModal">
        <slot />
    </div>

    <!-- Modal -->
    <BaseModal
        v-model:open="isOpen"
        size="5xl"
        :show-close="false"
        content-class="rounded-[20px] shadow-[0px_5px_25px_0px_rgba(0,0,0,0.3)]"
        body-class="p-8 !overflow-visible"
    >
        <div v-if="isLoading" class="flex items-center justify-center py-10">
            <Icon icon="mdi:loading" class="h-8 w-8 animate-spin text-gray-400" />
        </div>

        <div v-else class="flex flex-col">
            <!-- Title -->
            <div class="mb-8 text-center">
                <h2 class="text-2xl font-semibold text-black">
                    Create a New Task
                    <span v-if="selectedMemberTeam" class="text-base font-normal text-gray-600">({{ selectedMemberTeam }})</span>
                </h2>
            </div>

            <!-- Form Content - Two Columns -->
            <div class="flex gap-8">
                <!-- Left Column -->
                <div class="flex w-[350px] flex-col gap-5">
                    <!-- Event Stage -->
                    <div class="flex flex-col gap-1.5">
                        <label class="text-sm font-medium text-gray-700">
                            Event Stage<span class="text-red-600">*</span>
                        </label>
                        <select
                            v-model="form.stage_id"
                            class="rounded-lg border border-gray-300 bg-gray-100 px-3 py-2.5 text-sm text-gray-700 outline-none transition-colors hover:border-gray-400 focus:border-purple-500"
                            required
                        >
                            <option value="" disabled>
                                {{ stages.length === 0 ? 'No stages available' : 'Select a stage' }}
                            </option>
                            <option v-for="stage in stages" :key="stage.id" :value="stage.id">
                                {{ stage.name }}
                            </option>
                        </select>
                        <p class="text-xs text-gray-500">
                            {{ stages.length === 0 ? 'Run: php artisan db:seed --class=StageSeeder' : 'Select the event stage for this task' }}
                        </p>
                    </div>

                    <!-- Assign to -->
                    <div class="flex flex-col gap-1.5 relative" ref="memberDropdownRef">
                        <label class="text-sm font-medium text-gray-700">Assign to</label>
                        <div class="relative">
                            <button
                                type="button"
                                class="w-full rounded-lg border border-gray-300 bg-gray-100 px-3 py-2.5 text-left text-sm text-gray-700 outline-none transition-colors hover:border-gray-400 focus:border-purple-500"
                                @click="memberDropdownOpen = !memberDropdownOpen"
                            >
                                <span v-if="members.length === 0" class="text-gray-500">No members in this event</span>
                                <span v-else-if="form.assigned_to.length === 0" class="text-gray-500">Select members...</span>
                                <span v-else>{{ getSelectedMembersText }}</span>
                            </button>
                            <Icon icon="mdi:chevron-down" class="absolute right-3 top-1/2 -translate-y-1/2 h-5 w-5 text-gray-400 pointer-events-none" />
                        </div>

                        <!-- Selected members chips -->
                        <div v-if="form.assigned_to.length > 0" class="flex flex-wrap gap-2">
                            <div
                                v-for="memberId in form.assigned_to"
                                :key="memberId"
                                class="flex items-center gap-1.5 rounded-full bg-purple-100 px-3 py-1 text-xs"
                            >
                                <span class="text-purple-800">{{ members.find(m => m.id === memberId)?.name }}</span>
                                <button
                                    type="button"
                                    @click="toggleMember(memberId)"
                                    class="flex items-center justify-center text-purple-600 hover:text-purple-800"
                                >
                                    <Icon icon="mdi:close-circle" class="h-4 w-4" />
                                </button>
                            </div>
                        </div>

                        <!-- Dropdown with checkboxes -->
                        <div
                            v-if="memberDropdownOpen && members.length > 0"
                            class="absolute top-full left-0 right-0 mt-1 bg-white border border-gray-300 rounded-lg shadow-lg max-h-[250px] overflow-y-auto z-10"
                        >
                            <div class="py-1">
                                <label
                                    v-for="member in members"
                                    :key="member.id"
                                    class="flex items-center gap-3 px-3 py-2.5 transition-colors"
                                    :class="[
                                        isMemberSelected(member.id)
                                            ? 'bg-purple-50 cursor-not-allowed opacity-60'
                                            : 'hover:bg-purple-50 cursor-pointer'
                                    ]"
                                    @click="!isMemberSelected(member.id) && toggleMember(member.id)"
                                >
                                    <input
                                        type="checkbox"
                                        :checked="isMemberSelected(member.id)"
                                        :disabled="isMemberSelected(member.id)"
                                        class="h-4 w-4 rounded border-gray-300 text-purple-600 focus:ring-purple-500"
                                        :class="isMemberSelected(member.id) ? 'cursor-not-allowed' : 'cursor-pointer'"
                                    />
                                    <div class="flex flex-col flex-1">
                                        <span class="text-sm font-medium" :class="isMemberSelected(member.id) ? 'text-gray-500' : 'text-gray-900'">
                                            {{ member.name }}
                                        </span>
                                        <span v-if="member.team" class="text-xs text-gray-500">{{ member.team }}</span>
                                    </div>
                                </label>
                            </div>

                            <!-- Selected count footer -->
                            <div v-if="form.assigned_to.length > 0" class="border-t border-gray-200 bg-gray-50 px-3 py-2">
                                <p class="text-xs text-gray-600">
                                    {{ form.assigned_to.length }} member{{ form.assigned_to.length !== 1 ? 's' : '' }} selected
                                </p>
                            </div>
                        </div>

                        <p class="text-xs text-gray-500">
                            {{ members.length === 0 ? 'Add members to this event first from Team Management' : 'Select one or more members to assign this task' }}
                        </p>
                    </div>

                    <!-- Milestone Category -->
                    <div class="flex flex-col gap-1.5 relative" ref="categoryDropdownRef">
                        <label class="text-sm font-medium text-gray-700">Milestone Category</label>
                        <div class="relative">
                            <input
                                v-model="form.task_category_name"
                                type="text"
                                class="rounded-lg border border-gray-300 bg-gray-100 px-3 py-2.5 text-sm text-gray-700 outline-none transition-colors hover:border-gray-400 focus:border-purple-500 w-full"
                                placeholder="Type or select a category..."
                                @input="handleCategoryInput"
                                @focus="categoryInputFocused = true"
                            />
                            <Icon icon="mdi:chevron-down" class="absolute right-3 top-1/2 -translate-y-1/2 h-5 w-5 text-gray-400 pointer-events-none" />
                        </div>

                        <!-- Dropdown suggestions -->
                        <div
                            v-if="categoryInputFocused && filteredCategories.length > 0"
                            class="absolute top-full left-0 right-0 mt-1 bg-white border border-gray-300 rounded-lg shadow-lg max-h-[200px] overflow-y-auto z-10"
                        >
                            <button
                                v-for="category in filteredCategories"
                                :key="category.id"
                                type="button"
                                class="w-full text-left px-3 py-2 text-sm text-gray-700 hover:bg-purple-50 transition-colors"
                                @click="handleCategorySelect(category)"
                            >
                                {{ category.name }}
                            </button>
                        </div>

                        <!-- Create new message -->
                        <p class="text-xs text-gray-500">
                            <template v-if="form.task_category_name && !form.task_category_id">
                                <Icon icon="mdi:plus-circle" class="inline h-3.5 w-3.5 text-green-600" />
                                Will create new category: <strong>{{ form.task_category_name }}</strong>
                            </template>
                            <template v-else-if="form.task_category_id">
                                <Icon icon="mdi:check-circle" class="inline h-3.5 w-3.5 text-green-600" />
                                Selected existing category
                            </template>
                            <template v-else>
                                Type to search or create a new category
                            </template>
                        </p>
                    </div>

                    <!-- Priority -->
                    <div class="flex flex-col gap-1.5">
                        <label class="text-sm font-medium text-gray-700">Priority</label>
                        <div class="flex gap-2">
                            <button
                                type="button"
                                class="rounded-lg border px-5 py-2 text-sm font-medium transition-all"
                                :class="
                                    form.priority === 'high'
                                        ? 'border-red-500 bg-red-500 text-white shadow-sm'
                                        : 'border-red-500 bg-white text-red-500 hover:bg-red-50'
                                "
                                @click="setPriority('high')"
                            >
                                High
                            </button>
                            <button
                                type="button"
                                class="rounded-lg border px-5 py-2 text-sm font-medium transition-all"
                                :class="
                                    form.priority === 'medium'
                                        ? 'border-yellow-500 bg-yellow-500 text-white shadow-sm'
                                        : 'border-yellow-500 bg-white text-yellow-600 hover:bg-yellow-50'
                                "
                                @click="setPriority('medium')"
                            >
                                Medium
                            </button>
                            <button
                                type="button"
                                class="rounded-lg border px-5 py-2 text-sm font-medium transition-all"
                                :class="
                                    form.priority === 'low'
                                        ? 'border-green-500 bg-green-500 text-white shadow-sm'
                                        : 'border-green-500 bg-white text-green-600 hover:bg-green-50'
                                "
                                @click="setPriority('low')"
                            >
                                Low
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Right Column -->
                <div class="flex flex-1 flex-col gap-5">
                    <!-- Task Title -->
                    <div class="flex flex-col gap-1.5">
                        <label class="text-sm font-medium text-gray-700">
                            Task Title<span class="text-red-600">*</span>
                        </label>
                        <input
                            v-model="form.title"
                            type="text"
                            class="rounded-lg border border-gray-300 bg-gray-100 px-3 py-2.5 text-sm text-gray-700 outline-none transition-colors hover:border-gray-400 focus:border-purple-500"
                            placeholder="Enter a clear task title..."
                            required
                        />
                        <p class="text-xs text-gray-500">Provide a brief, descriptive title for the task</p>
                    </div>

                    <!-- About the Task -->
                    <div class="flex flex-col gap-1.5">
                        <label class="text-sm font-medium text-gray-700">
                            About the Task<span class="text-red-600">*</span>
                        </label>
                        <Textarea
                            v-model="form.description"
                            :rows="6"
                            class="rounded-lg border border-gray-300 bg-gray-100 px-3 py-2.5 text-sm text-gray-700 outline-none transition-colors hover:border-gray-400 focus:border-purple-500 resize-none"
                            placeholder="Describe the task..."
                            required
                        />
                        <p class="text-xs text-gray-500">Provide detailed information about what needs to be done</p>
                    </div>

                    <!-- Due Date -->
                    <div class="flex flex-col gap-1.5">
                        <label class="text-sm font-medium text-gray-700">Due Date:</label>
                        <div class="flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-3 py-2.5">
                            <div class="flex flex-1 flex-col gap-1">
                                <span class="text-xs text-gray-500">Select</span>
                                <input
                                    v-model="form.plan_end_date"
                                    type="datetime-local"
                                    class="w-full bg-transparent text-sm text-gray-700 outline-none"
                                    placeholder="yyyy/mm/dd, 00:00 am"
                                />
                            </div>
                            <!-- <Icon icon="mdi:calendar" class="h-5 w-5 text-gray-500" /> -->
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <template #footer>
            <button
                type="button"
                class="rounded-lg px-6 py-2 text-sm font-medium text-gray-600 transition-colors hover:bg-gray-100"
                @click="handleCancel"
            >
                Cancel
            </button>
            <button
                type="button"
                class="rounded-lg bg-eventlink px-6 py-2 text-sm font-medium text-white"
                :disabled="!form.stage_id || !form.title || !form.description || !form.priority || isLoading"
                @click="handleCreate"
            >
                Create Task
            </button>
        </template>
    </BaseModal>
</template>
