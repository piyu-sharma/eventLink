<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps({
    /**
     * The current value of the stepper. Used for v-model.
     */
    modelValue: {
        type: Number,
        default: 0,
    },
    /**
     * The minimum allowed value.
     */
    min: {
        type: Number,
        default: 0,
    },
    /**
     * The maximum allowed value.
     */
    max: {
        type: Number,
        default: Infinity,
    },
});

const emit = defineEmits(['update:modelValue']);

const count = computed({
    get() {
        return props.modelValue;
    },
    set(newValue) {
        emit('update:modelValue', newValue);
    },
});

const increment = () => {
    if (count.value < props.max) {
        count.value++;
    }
};

const decrement = () => {
    if (count.value > props.min) {
        count.value--;
    }
};
</script>

<template>
    <div class="flex items-center space-x-1 rounded-full bg-[#777777] px-1 py-0.5 shadow-md select-none">
        <!-- Minus Button -->
        <button
            type="button"
            @click="decrement"
            :disabled="count <= min"
            class="bg-white/50text-gray-700 flex h-5 w-5 cursor-pointer items-center justify-center rounded-full bg-white transition-colors duration-150 ease-in-out hover:bg-gray-200 disabled:cursor-not-allowed disabled:opacity-500"
            aria-label="Decrement value"
        >
            <span class="text-[20px] text-[#777777]">-</span>
        </button>

        <!-- Count Display -->
        <span class="-my-1 flex w-6 items-center justify-center pt-0.5 text-[20px] text-white tabular-nums">
            {{ count }}
        </span>

        <!-- Plus Button -->
        <button
            type="button"
            @click="increment"
            :disabled="count >= max"
            class="flex h-5 w-5 cursor-pointer items-center justify-center rounded-full bg-white text-gray-700 transition-colors duration-150 ease-in-out hover:bg-gray-200 disabled:cursor-not-allowed disabled:opacity-50"
            aria-label="Increment value"
        >
            <span class="text-[20px] text-[#777777]">+</span>
        </button>
    </div>
</template>
