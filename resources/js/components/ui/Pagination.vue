<script setup lang="ts">
import { cn } from '@/lib/utils';
import { Icon } from '@iconify/vue';
import type { ClassValue } from 'clsx';
import { computed } from 'vue';

interface Props {
    currentPage: number;
    totalPages: number;
    class?: ClassValue;
}

const props = defineProps<Props>();
const emit = defineEmits<{
    'update:currentPage': [page: number];
}>();

const canGoPrevious = computed(() => props.currentPage > 1);
const canGoNext = computed(() => props.currentPage < props.totalPages);

const handlePrevious = () => {
    if (canGoPrevious.value) {
        emit('update:currentPage', props.currentPage - 1);
    }
};

const handleNext = () => {
    if (canGoNext.value) {
        emit('update:currentPage', props.currentPage + 1);
    }
};

const containerClass = computed(() => cn('flex items-center justify-between pt-3', props.class));
</script>

<template>
    <div :class="containerClass">
        <span class="text-sm text-text-secondary">Page {{ currentPage }} / {{ totalPages }}</span>
        <div class="flex items-center gap-1">
            <button
                type="button"
                class="flex h-7 w-7 items-center justify-center transition-colors"
                :class="canGoPrevious ? 'cursor-pointer text-black hover:text-primary' : 'cursor-not-allowed text-disabled'"
                :disabled="!canGoPrevious"
                @click="handlePrevious"
            >
                <Icon icon="mdi:chevron-left" class="h-6 w-6" />
            </button>
            <button
                type="button"
                class="flex h-7 w-7 items-center justify-center transition-colors"
                :class="canGoNext ? 'cursor-pointer text-black hover:text-primary' : 'cursor-not-allowed text-disabled'"
                :disabled="!canGoNext"
                @click="handleNext"
            >
                <Icon icon="mdi:chevron-right" class="h-6 w-6" />
            </button>
        </div>
    </div>
</template>
