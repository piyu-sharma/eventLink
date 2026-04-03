<script setup lang="ts">
import { cn } from '@/lib/utils';
import { computed } from 'vue';

interface SelectProps {
    modelValue?: string | number;
    placeholder?: string;
    disabled?: boolean;
    items?: Array<{ label: string; value: string | number }>;
    valueKey?: 'label' | 'value';
    labelKey?: 'label' | 'value';
    size?: 'xs' | 'sm' | 'md' | 'lg' | 'xl';
    color?: 'primary' | 'secondary' | 'success' | 'info' | 'warning' | 'error' | 'neutral';
    variant?: 'outline' | 'soft' | 'ghost' | 'subtle' | 'none';
    trailingIcon?: string;
    defaultOpen?: boolean;
    class?: string;
    ui?: Record<string, any>;
}

const props = withDefaults(defineProps<SelectProps>(), {
    valueKey: 'value',
    labelKey: 'label',
    trailingIcon: 'mdi:arrow-drop-down-circle',
});

const emit = defineEmits<{
    'update:modelValue': [value: string | number | undefined];
}>();

// Check if the select is empty
const isEmpty = computed(() => {
    return props.modelValue === undefined || props.modelValue === '';
});

// Dynamic UI configuration based on empty/filled state
const dynamicUI = computed(() => {
    const baseUI = props.ui || {};
    const userBaseClasses = baseUI.base || '';
    const glowClasses = 'transition-shadow duration-200 hover:shadow-[0_0_0_2px_rgba(75,41,118,0.3)] focus:shadow-[0_0_0_2px_rgba(75,41,118,0.3)]';

    const trailingIconClasses = 'text-[#777777] transition-transform duration-200 group-data-[state=open]:rotate-180';
    const placeholderClasses = 'text-[#777777]';

    // When empty: dark gray background with white text/icon to signal "choose a value"
    if (isEmpty.value) {
        return {
            ...baseUI,
            base: cn('group !bg-[#777777] !text-white !border-0 !outline-none !ring-0 focus:!ring-0 focus:!outline-none focus:!border-0 focus:!shadow-none rounded-[10px] h-[29px] px-[5px] py-[5px]', glowClasses, userBaseClasses),
            trailingIcon: 'text-white transition-transform duration-200 group-data-[state=open]:rotate-180',
            placeholder: 'text-white',
        };
    }

    // When filled: background white, border #D9D9D9, rounded-[10px] - keep same size
    return {
        ...baseUI,
        base: cn('group !bg-white !border !border-[#D9D9D9] focus:!border-[#D9D9D9] focus:!ring-0 focus:!outline-none focus:!shadow-none rounded-[10px] h-[29px] px-[5px] py-[5px]', glowClasses, userBaseClasses),
        trailingIcon: trailingIconClasses,
        placeholder: placeholderClasses,
    };
});

// Override variant when empty to prevent default border styles
const dynamicVariant = computed(() => {
    return isEmpty.value ? 'none' : props.variant;
});

// Pass through class prop without modification
const selectClass = computed(() => props.class || '');
</script>

<template>
    <USelect
        :model-value="modelValue"
        :placeholder="placeholder"
        :disabled="disabled"
        :items="items"
        :value-key="valueKey"
        :label-key="labelKey"
        :size="size"
        :color="color"
        :variant="dynamicVariant"
        :trailing-icon="trailingIcon"
        :default-open="defaultOpen"
        :class="selectClass"
        :ui="dynamicUI"
        @update:model-value="emit('update:modelValue', $event)"
    />
</template>
