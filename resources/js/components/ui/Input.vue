<script setup lang="ts">
import { cn } from '@/lib/utils';
import { computed, useSlots } from 'vue';

interface InputProps {
    modelValue?: string | number;
    type?: string;
    placeholder?: string;
    disabled?: boolean;
    size?: 'xs' | 'sm' | 'md' | 'lg' | 'xl';
    color?: 'primary' | 'secondary' | 'accent' | 'success' | 'info' | 'warning' | 'error' | 'neutral';
    class?: string;
    ui?: Record<string, any>;
}

const props = withDefaults(defineProps<InputProps>(), {
    type: 'text',
    size: 'md',
});

const sizeConfig = {
    xs: { text: 'text-xs', height: 'h-[24px]', padding: 'px-1 py-1' },
    sm: { text: 'text-sm', height: 'h-[27px]', padding: 'px-1.5 py-1' },
    md: { text: 'text-sm', height: 'h-[29px]', padding: 'px-[5px] py-[5px]' },
    lg: { text: 'text-lg', height: 'h-[34px]', padding: 'px-2 py-1.5' },
    xl: { text: 'text-xl', height: 'h-[38px]', padding: 'px-2.5 py-2' },
};

const emit = defineEmits<{
    'update:modelValue': [value: string | number];
}>();

const slots = useSlots();

// Check if the input is empty
const isEmpty = computed(() => {
    return !props.modelValue || (typeof props.modelValue === 'string' && props.modelValue.trim() === '');
});

// Wrapper div classes - this is the visual "input box"
const wrapperClasses = computed(() => {
    const s = sizeConfig[props.size ?? 'md'];
    const base = `flex items-center rounded-lg ${s.height} ${s.padding} ${s.text} transition-shadow duration-200`;

    if (isEmpty.value) {
        // Empty state: gray background, no border
        return cn(base, 'bg-[#D9D9D9] border-0 hover:shadow-[0_0_0_2px_rgba(75,41,118,0.3)] focus-within:shadow-[0_0_0_2px_rgba(75,41,118,0.3)]', props.class);
    }

    // Filled state: white background, gray border
    return cn(base, 'bg-white border border-[#D9D9D9] hover:shadow-[0_0_0_2px_rgba(75,41,118,0.3)] focus-within:shadow-[0_0_0_2px_rgba(75,41,118,0.3)]', props.class);
});

// UInput becomes transparent and borderless inside the wrapper
const inputUI = computed(() => {
    return {
        base: '!bg-transparent !border-0 !ring-0 !shadow-none !outline-none focus:!ring-0 focus:!border-0 focus:!shadow-none !p-0 !h-auto',
    };
});
</script>

<template>
    <div :class="wrapperClasses">
        <UInput
            :model-value="modelValue"
            :type="type"
            :placeholder="placeholder"
            :disabled="disabled"
            :size="size"
            :color="color"
            variant="none"
            class="flex-1"
            :ui="inputUI"
            @update:model-value="emit('update:modelValue', $event)"
        />
        <div v-if="slots.trailing" class="flex items-center ml-2">
            <slot name="trailing" />
        </div>
    </div>
</template>
