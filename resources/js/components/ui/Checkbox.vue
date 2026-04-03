<script setup lang="ts">
import { cn } from '@/lib/utils';
import { computed, useSlots } from 'vue';

interface CheckboxProps {
    modelValue?: boolean;
    label?: string;
    disabled?: boolean;
    error?: string | boolean;
    size?: 'xs' | 'sm' | 'md' | 'lg' | 'xl';
    color?: 'primary' | 'secondary' | 'accent' | 'success' | 'info' | 'warning' | 'error' | 'neutral';
    class?: string;
    ui?: Record<string, any>;
}

const props = withDefaults(defineProps<CheckboxProps>(), {
    modelValue: false,
    color: 'primary',
});

const emit = defineEmits<{
    'update:modelValue': [value: boolean];
}>();

const slots = useSlots();

// Check if the checkbox is checked
const isChecked = computed(() => {
    return props.modelValue === true;
});

// Check if label slot or prop is provided
const hasLabel = computed(() => {
    return !!slots.label || !!props.label;
});

// Check if there's an error
const hasError = computed(() => {
    return !!props.error;
});

// Error message to display (if error is a string)
const errorMessage = computed(() => {
    return typeof props.error === 'string' ? props.error : '';
});

// Dynamic UI configuration based on checked/unchecked state and error state
const dynamicUI = computed(() => {
    const baseUI = props.ui || {};
    const userBaseClasses = baseUI.base || '';

    // Error state styling
    if (hasError.value) {
        if (!isChecked.value) {
            // Unchecked with error: red border
            return {
                ...baseUI,
                base: cn(
                    '!bg-[#D9D9D9] !border !border-red-500 !ring-0 !shadow-none focus:!ring-0 focus:!outline-none focus:!border-red-500 focus:!shadow-none rounded transition-colors',
                    userBaseClasses
                ),
            };
        }
        // Checked with error: primary color but with red border
        return {
            ...baseUI,
            base: cn(
                '!bg-primary !border !border-red-500 !ring-0 !shadow-none focus:!ring-0 focus:!outline-none focus:!border-red-500 focus:!shadow-none rounded transition-colors',
                userBaseClasses
            ),
        };
    }

    // Unchecked state: gray background (#D9D9D9), no border
    if (!isChecked.value) {
        return {
            ...baseUI,
            base: cn(
                '!bg-[#D9D9D9] !border-0 !ring-0 !shadow-none focus:!ring-0 focus:!outline-none focus:!border-0 focus:!shadow-none rounded transition-colors',
                userBaseClasses
            ),
        };
    }

    // Checked state: primary color background with matching border
    return {
        ...baseUI,
        base: cn(
            '!bg-primary !border !border-primary !ring-0 !shadow-none focus:!ring-0 focus:!outline-none focus:!border-primary focus:!shadow-none rounded transition-colors',
            userBaseClasses
        ),
    };
});

// Wrapper classes for disabled state opacity
const wrapperClasses = computed(() => {
    return cn(
        'flex flex-col gap-1',
        props.disabled && 'opacity-50 cursor-not-allowed'
    );
});

// Label classes
const labelClasses = computed(() => {
    return cn(
        'text-sm text-gray-700',
        hasError.value && 'text-red-500'
    );
});
</script>

<template>
    <div :class="wrapperClasses">
        <div class="flex items-center gap-2">
            <UCheckbox
                :model-value="modelValue"
                :disabled="disabled"
                :size="size"
                :color="color"
                :class="props.class"
                :ui="dynamicUI"
                @update:model-value="emit('update:modelValue', $event)"
            />
            <span v-if="hasLabel" :class="labelClasses">
                <slot name="label">{{ label }}</slot>
            </span>
        </div>
        <span v-if="errorMessage" class="text-xs text-red-500 ml-6">{{ errorMessage }}</span>
    </div>
</template>
