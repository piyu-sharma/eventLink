<script setup lang="ts">
import { cn } from '@/lib/utils';
import { computed } from 'vue';

interface TextareaProps {
    modelValue?: string;
    placeholder?: string;
    disabled?: boolean;
    rows?: number;
    size?: 'xs' | 'sm' | 'md' | 'lg' | 'xl';
    color?: 'primary' | 'secondary' | 'accent' | 'success' | 'info' | 'warning' | 'error' | 'neutral';
    class?: string;
    ui?: Record<string, any>;
}

const props = withDefaults(defineProps<TextareaProps>(), {
    rows: 3,
});

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

// Check if the textarea is empty
const isEmpty = computed(() => {
    return !props.modelValue || props.modelValue.trim() === '';
});

// Wrapper div classes - this is the visual "textarea box"
const wrapperClasses = computed(() => {
    const base = 'flex rounded-lg px-[8px] py-[8px]';

    if (isEmpty.value) {
        // Empty state: gray background, no border
        return cn(base, 'bg-[#D9D9D9] border-0', props.class);
    }

    // Filled state: white background, gray border
    return cn(base, 'bg-white border border-[#D9D9D9]', props.class);
});

// UTextarea becomes transparent and borderless inside the wrapper
const textareaUI = computed(() => {
    return {
        base: '!bg-transparent !border-0 !ring-0 !shadow-none !outline-none focus:!ring-0 focus:!border-0 focus:!shadow-none !p-0 !resize-none placeholder:text-[#777777]',
    };
});
</script>

<template>
    <div :class="wrapperClasses">
        <UTextarea
            :model-value="modelValue"
            :placeholder="placeholder"
            :disabled="disabled"
            :rows="rows"
            :size="size"
            variant="none"
            class="flex-1"
            :ui="textareaUI"
            @update:model-value="emit('update:modelValue', $event)"
        />
    </div>
</template>
