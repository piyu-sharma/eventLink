<script setup lang="ts">
import BaseModal from '@/components/ui/Modal/BaseModal.vue';
import Button from '@/components/ui/Button.vue';
import WysiwygEditor from '@/components/ui/WysiwygEditor.vue';
import { Icon } from '@iconify/vue';
import { ref, computed, watch } from 'vue';

interface Task {
    id: string;
    title: string;
    description: string;
    plan_end_date?: string | null;
}

interface Props {
    open: boolean;
    task: Task | null;
}

const props = defineProps<Props>();
const emit = defineEmits<{
    'update:open': [value: boolean];
    'request-revision': [data: RevisionData];
}>();

interface RevisionData {
    comment: string;
    newDueDate: string;
    files: File[];
}

const isOpen = computed({
    get: () => props.open,
    set: (value) => emit('update:open', value),
});

// Form data
const comment = ref<string>('');
const newDueDate = ref<string>('');
const newDueTime = ref<string>('00:00');
const selectedFiles = ref<File[]>([]);

// Current timestamp for display
const currentTimestamp = computed(() => {
    const now = new Date();
    const options: Intl.DateTimeFormatOptions = {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        hour: 'numeric',
        minute: 'numeric',
        hour12: true,
    };
    return `Time stamp: ${now.toLocaleDateString('en-US', options)}`;
});

// Watch for task changes to set initial due date
watch(
    () => props.task,
    (task) => {
        if (task?.plan_end_date) {
            const date = new Date(task.plan_end_date);
            newDueDate.value = date.toISOString().split('T')[0];
            const hours = String(date.getHours()).padStart(2, '0');
            const minutes = String(date.getMinutes()).padStart(2, '0');
            newDueTime.value = `${hours}:${minutes}`;
        }
    },
    { immediate: true }
);

const handleClose = () => {
    isOpen.value = false;
    // Reset form
    comment.value = '';
    newDueDate.value = '';
    newDueTime.value = '00:00';
    selectedFiles.value = [];
};

const handleFilesSelected = (files: File[]) => {
    // Append new files to existing ones
    selectedFiles.value = [...selectedFiles.value, ...files];
};

const removeFile = (index: number) => {
    selectedFiles.value.splice(index, 1);
};

const formatFileSize = (bytes: number): string => {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
};

const handleRequestRevision = () => {
    // Strip HTML tags to check if there's actual content
    const tempDiv = document.createElement('div');
    tempDiv.innerHTML = comment.value;
    const textContent = tempDiv.textContent || tempDiv.innerText || '';

    if (!textContent.trim()) {
        return;
    }

    // Combine date and time
    const fullDateTime = newDueDate.value && newDueTime.value
        ? `${newDueDate.value} ${newDueTime.value}`
        : '';

    emit('request-revision', {
        comment: comment.value,
        newDueDate: fullDateTime,
        files: selectedFiles.value,
    });
    // Don't close the dialog - let parent handle it
};

const isCommentEmpty = computed(() => {
    if (!comment.value) return true;
    const tempDiv = document.createElement('div');
    tempDiv.innerHTML = comment.value;
    const textContent = tempDiv.textContent || tempDiv.innerText || '';
    return !textContent.trim();
});
</script>

<template>
    <BaseModal
        :open="isOpen"
        @close="handleClose"
        size="4xl"
        :show-close="true"
    >
        <div class="flex flex-col gap-6">
            <!-- Header -->
            <div class="text-center">
                <h2 class="text-2xl font-semibold text-black">Request Revision?</h2>
                <p class="mt-1 text-sm text-gray-500">{{ currentTimestamp }}</p>
            </div>

            <!-- Two Column Layout -->
            <div class="grid grid-cols-[1.5fr,1fr] gap-6">
                <!-- Left Column: Revision Description -->
                <div class="flex flex-col">
                    <label class="mb-2 text-sm font-medium text-gray-700">Revision Description</label>
                    <div class="h-[280px]">
                        <WysiwygEditor
                            v-model="comment"
                            placeholder="Enter revision details..."
                            @files-selected="handleFilesSelected"
                        />
                    </div>
                </div>

                <!-- Right Column: New Due Date -->
                <div class="flex flex-col">
                    <label class="mb-2 text-sm font-medium text-gray-700">New Due Date:</label>
                    <div class="space-y-3">
                        <!-- Date Input -->
                        <div class="relative">
                            <input
                                v-model="newDueDate"
                                type="date"
                                class="w-full rounded-lg border-2 border-gray-300 px-3 py-2.5 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                            />
                        </div>

                        <!-- Time Input -->
                        <div class="relative">
                            <input
                                v-model="newDueTime"
                                type="time"
                                class="w-full rounded-lg border-2 border-gray-300 px-3 py-2.5 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <!-- Selected Files -->
            <div v-if="selectedFiles.length > 0" class="space-y-2">
                <label class="text-sm font-medium text-gray-700">Attached Files:</label>
                <div class="space-y-2">
                    <div
                        v-for="(file, index) in selectedFiles"
                        :key="index"
                        class="flex items-center justify-between rounded-lg border border-gray-200 bg-gray-50 px-3 py-2"
                    >
                        <div class="flex items-center gap-2">
                            <Icon icon="mdi:file-document" class="h-5 w-5 text-gray-500" />
                            <div>
                                <p class="text-sm font-medium text-gray-900">{{ file.name }}</p>
                                <p class="text-xs text-gray-500">{{ formatFileSize(file.size) }}</p>
                            </div>
                        </div>
                        <button
                            @click="removeFile(index)"
                            class="text-red-500 hover:text-red-700"
                            type="button"
                        >
                            <Icon icon="mdi:close-circle" class="h-5 w-5" />
                        </button>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="flex items-center justify-between border-t border-gray-200 pt-6">
                <Button
                    variant="outline"
                    @click="handleClose"
                    class="border-2 border-gray-300 px-6 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                >
                    Cancel
                </Button>
                <Button
                    variant="primary"
                    @click="handleRequestRevision"
                    :disabled="isCommentEmpty"
                    class="bg-orange-500 px-6 py-2 text-sm font-semibold text-white shadow-md hover:bg-orange-600 disabled:opacity-50"
                >
                    Request Revision
                </Button>
            </div>
        </div>
    </BaseModal>
</template>
