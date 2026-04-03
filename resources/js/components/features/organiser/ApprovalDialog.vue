<script setup lang="ts">
import BaseModal from '@/components/ui/Modal/BaseModal.vue';
import Button from '@/components/ui/Button.vue';
import { Icon } from '@iconify/vue';
import { ref, computed } from 'vue';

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
    'approve': [data: ApprovalData];
}>();

interface ApprovalData {
    taskComplexity: string;
    fulfilledRequirements: number;
    workQuality: number;
    dataAccuracy: number;
    comment: string;
}

const isOpen = computed({
    get: () => props.open,
    set: (value) => emit('update:open', value),
});

// Form data
const taskComplexity = ref<string>('low');
const fulfilledRequirements = ref<number>(90);
const workQuality = ref<number>(0);
const dataAccuracy = ref<number>(0);
const comment = ref<string>('');

// Format due date
const formattedDueDate = computed(() => {
    if (!props.task?.plan_end_date) return 'No due date';
    const date = new Date(props.task.plan_end_date);
    const day = String(date.getDate()).padStart(2, '0');
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const year = date.getFullYear();
    return `${day}/${month}/${year}`;
});

const handleClose = () => {
    isOpen.value = false;
    // Reset form
    taskComplexity.value = 'low';
    fulfilledRequirements.value = 90;
    workQuality.value = 0;
    dataAccuracy.value = 0;
    comment.value = '';
};

const handleApprove = () => {
    emit('approve', {
        taskComplexity: taskComplexity.value,
        fulfilledRequirements: fulfilledRequirements.value,
        workQuality: workQuality.value,
        dataAccuracy: dataAccuracy.value,
        comment: comment.value,
    });
    // Don't close the dialog - let parent handle it
};

// Star rating helper
const setRating = (type: 'work' | 'data', rating: number) => {
    if (type === 'work') {
        workQuality.value = rating;
    } else {
        dataAccuracy.value = rating;
    }
};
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
                <h2 class="text-2xl font-semibold text-black">Approve this task?</h2>
            </div>

            <!-- Task complexity -->
            <div>
                <label class="mb-3 block text-base font-semibold text-gray-900">Task complexity:</label>
                <div class="flex gap-3">
                    <button
                        @click="taskComplexity = 'low'"
                        :class="[
                            'flex-1 rounded-full px-6 py-2.5 text-base font-semibold transition-all',
                            taskComplexity === 'low'
                                ? 'bg-green-500 text-white shadow-lg'
                                : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
                        ]"
                    >
                        Low
                    </button>
                    <button
                        @click="taskComplexity = 'medium'"
                        :class="[
                            'flex-1 rounded-full px-6 py-2.5 text-base font-semibold transition-all',
                            taskComplexity === 'medium'
                                ? 'bg-yellow-500 text-white shadow-lg'
                                : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
                        ]"
                    >
                        Medium
                    </button>
                    <button
                        @click="taskComplexity = 'high'"
                        :class="[
                            'flex-1 rounded-full px-6 py-2.5 text-base font-semibold transition-all',
                            taskComplexity === 'high'
                                ? 'bg-red-500 text-white shadow-lg'
                                : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
                        ]"
                    >
                        High
                    </button>
                </div>
            </div>

            <!-- Fulfilled requirements -->
            <div>
                <div class="mb-3 flex items-center justify-between">
                    <label class="text-base font-semibold text-gray-900">Fulfilled requirements:</label>
                    <span class="text-lg font-bold text-primary">{{ fulfilledRequirements }}%</span>
                </div>
                <input
                    v-model.number="fulfilledRequirements"
                    type="range"
                    min="0"
                    max="100"
                    step="5"
                    class="h-3 w-full cursor-pointer appearance-none rounded-lg bg-gray-200 accent-primary [&::-webkit-slider-thumb]:h-5 [&::-webkit-slider-thumb]:w-5 [&::-webkit-slider-thumb]:appearance-none [&::-webkit-slider-thumb]:rounded-full [&::-webkit-slider-thumb]:bg-primary [&::-moz-range-thumb]:h-5 [&::-moz-range-thumb]:w-5 [&::-moz-range-thumb]:appearance-none [&::-moz-range-thumb]:rounded-full [&::-moz-range-thumb]:border-0 [&::-moz-range-thumb]:bg-primary"
                />
            </div>

            <!-- Work quality -->
            <div>
                <label class="mb-3 block text-base font-semibold text-gray-900">Work quality:</label>
                <div class="flex justify-center gap-2">
                    <button
                        v-for="star in 5"
                        :key="`work-${star}`"
                        @click="setRating('work', star)"
                        class="transition-transform hover:scale-110 active:scale-95"
                    >
                        <Icon
                            icon="mdi:star"
                            :class="[
                                'h-10 w-10',
                                star <= workQuality ? 'text-yellow-400' : 'text-gray-300'
                            ]"
                        />
                    </button>
                </div>
            </div>

            <!-- Data accuracy -->
            <div>
                <label class="mb-3 block text-base font-semibold text-gray-900">Data accuracy:</label>
                <div class="flex justify-center gap-2">
                    <button
                        v-for="star in 5"
                        :key="`data-${star}`"
                        @click="setRating('data', star)"
                        class="transition-transform hover:scale-110 active:scale-95"
                    >
                        <Icon
                            icon="mdi:star"
                            :class="[
                                'h-10 w-10',
                                star <= dataAccuracy ? 'text-yellow-400' : 'text-gray-300'
                            ]"
                        />
                    </button>
                </div>
            </div>

            <!-- Comment -->
            <div>
                <label class="mb-3 block text-base font-semibold text-gray-900">Comment:</label>
                <textarea
                    v-model="comment"
                    rows="5"
                    class="w-full rounded-lg border-2 border-gray-300 px-4 py-3 text-base focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                    placeholder="Add your comments here..."
                ></textarea>
            </div>

            <!-- Actions -->
            <div class="flex items-center justify-end gap-4 border-t border-gray-200 pt-6">
                <Button
                    variant="outline"
                    @click="handleClose"
                    class="min-w-[120px] border-2 border-gray-300 px-6 py-2.5 text-base font-semibold text-gray-700 hover:bg-gray-50"
                >
                    Cancel
                </Button>
                <Button
                    variant="primary"
                    @click="handleApprove"
                    class="min-w-[120px] bg-accent px-6 py-2.5 text-base font-semibold text-gray-900 shadow-lg hover:bg-accent/90"
                >
                    Approve
                </Button>
            </div>
        </div>
    </BaseModal>
</template>
