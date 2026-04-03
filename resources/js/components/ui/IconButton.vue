<script setup lang="ts">
import { cn } from '@/lib/utils';
import { Icon } from '@iconify/vue';
import type { ClassValue } from 'clsx';
import { computed } from 'vue';

interface Props {
    icon: string;
    label?: string;
    color?: 'accent' | 'muted' | 'primary';
    size?: 'sm' | 'md';
    disabled?: boolean;
    class?: ClassValue;
}

const props = withDefaults(defineProps<Props>(), {
    color: 'accent',
    size: 'sm',
    disabled: false,
});

const colorClasses = {
    accent: 'bg-accent text-white',
    muted: 'bg-muted text-white',
    primary: 'bg-primary text-white',
};

const sizeClasses = {
    sm: 'h-6 px-2.5 py-1 text-[10px]',
    md: 'h-8 px-3 py-1.5 text-[12px]',
};

const iconSizeClasses = {
    sm: 'h-3 w-3',
    md: 'h-4 w-4',
};

const buttonClass = computed(() =>
    cn(
        'inline-flex items-center justify-center gap-1.5 rounded-[18px] font-medium transition-opacity',
        colorClasses[props.color],
        sizeClasses[props.size],
        props.disabled ? 'cursor-not-allowed opacity-50' : 'cursor-pointer hover:opacity-90',
        props.class,
    ),
);
</script>

<template>
    <button type="button" :class="buttonClass" :disabled="disabled">
        <Icon :icon="icon" :class="iconSizeClasses[size]" />
        <span v-if="label">{{ label }}</span>
    </button>
</template>
