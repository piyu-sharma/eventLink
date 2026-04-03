<script setup lang="ts">
import { cn } from '@/lib/utils';
import { computed, provide } from 'vue';
import Radio from './Radio.vue';

interface RadioItem {
    label: string;
    value: string | number | boolean;
    disabled?: boolean;
}

interface RadioGroupProps {
    modelValue?: string | number | boolean | null;
    name?: string;
    items?: RadioItem[];
    orientation?: 'horizontal' | 'vertical';
    size?: 'xs' | 'sm' | 'md' | 'lg' | 'xl';
    color?: 'primary' | 'secondary' | 'accent' | 'success' | 'info' | 'warning' | 'error' | 'neutral';
    disabled?: boolean;
    error?: string | boolean;
    class?: string;
}

const props = withDefaults(defineProps<RadioGroupProps>(), {
    orientation: 'vertical',
    color: 'primary',
    disabled: false,
});

const emit = defineEmits<{
    'update:modelValue': [value: string | number | boolean];
}>();

// Provide the group context to child Radio components
provide('radioGroupValue', computed(() => props.modelValue));
provide('radioGroupName', props.name);

// Check if there's an error
const hasError = computed(() => {
    return !!props.error;
});

// Error message to display (if error is a string)
const errorMessage = computed(() => {
    return typeof props.error === 'string' ? props.error : '';
});

// Handle selection from child radios
const handleSelect = (value: string | number | boolean) => {
    if (!props.disabled) {
        emit('update:modelValue', value);
    }
};

// Wrapper classes based on orientation, disabled state
const wrapperClasses = computed(() => {
    return cn(
        'flex flex-col gap-1'
    );
});

// Radio group container classes
const radioContainerClasses = computed(() => {
    return cn(
        'flex gap-3',
        props.orientation === 'vertical' ? 'flex-col' : 'flex-row flex-wrap items-center',
        props.disabled && 'opacity-50 cursor-not-allowed',
        props.class
    );
});
</script>

<template>
    <div :class="wrapperClasses">
        <div :class="radioContainerClasses" role="radiogroup">
            <!-- Render items from array if provided -->
            <template v-if="items && items.length > 0">
                <Radio
                    v-for="item in items"
                    :key="String(item.value)"
                    :model-value="modelValue"
                    :value="item.value"
                    :label="item.label"
                    :disabled="disabled || item.disabled"
                    :error="hasError"
                    :size="size"
                    :color="color"
                    @update:model-value="handleSelect"
                />
            </template>
            <!-- Or use slot for custom Radio components -->
            <slot v-else :selected="modelValue" :select="handleSelect" :size="size" :color="color" :disabled="disabled" :error="hasError" />
        </div>
        <span v-if="errorMessage" class="text-xs text-red-500 mt-1">{{ errorMessage }}</span>
    </div>
</template>
