<script setup lang="ts">
import { Icon } from '@iconify/vue';
import { ref } from 'vue';

const props = defineProps({
    /**
     * The current rating value (1-10). Used for v-model.
     */
    modelValue: {
        type: Number,
        default: 0,
    },
    /**
     * The maximum rating value.
     */
    max: {
        type: Number,
        default: 10,
    },
    /**
     * Labels for the start and end of the rating scale
     */
    labels: {
        type: Array as () => string[],
        default: () => [],
    },
});

const emit = defineEmits(['update:modelValue']);

const hoveredStar = ref<number | null>(null);

const selectRating = (rating: number) => {
    emit('update:modelValue', rating);
};

const hoverStar = (rating: number | null) => {
    hoveredStar.value = rating;
};

const getStarIcon = (index: number): string => {
    const displayValue = hoveredStar.value ?? props.modelValue;
    return index <= displayValue ? 'mdi:star' : 'mdi:star-outline';
};

const getStarColor = (index: number): string => {
    const displayValue = hoveredStar.value ?? props.modelValue;
    return index <= displayValue ? '#FFD700' : '#D1D5DB';
};
</script>

<template>
    <div class="flex max-w-[400px] flex-col gap-2">
        <div class="flex items-center justify-between gap-1">
            <button
                v-for="i in max"
                :key="i"
                type="button"
                @click="selectRating(i)"
                @mouseenter="hoverStar(i)"
                @mouseleave="hoverStar(null)"
                class="cursor-pointer transition-transform hover:scale-110"
                :aria-label="`Rate ${i} out of ${max}`"
            >
                <Icon :icon="getStarIcon(i)" :color="getStarColor(i)" class="size-6 md:size-8" />
            </button>
        </div>
        <div v-if="labels.length === 2" class="flex justify-between text-[12px] text-gray-500">
            <span>{{ labels[0] }}</span>
            <span>{{ labels[1] }}</span>
        </div>
    </div>
</template>
