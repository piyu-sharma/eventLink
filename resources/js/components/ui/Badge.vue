<script setup lang="ts">
import { cn } from '@/lib/utils';
import { Icon } from '@iconify/vue';
import type { ClassValue } from 'clsx';
import { computed } from 'vue';

type BadgeVariant = 'primary' | 'secondary' | 'accent' | 'outline' | 'muted';
type BadgeSize = 'sm' | 'md' | 'lg';

interface Props {
    variant?: BadgeVariant;
    size?: BadgeSize;
    icon?: string;
    class?: ClassValue;
}

const props = withDefaults(defineProps<Props>(), {
    variant: 'primary',
    size: 'sm',
});

const variantStyles: Record<BadgeVariant, string> = {
    primary: 'bg-eventlink text-white',
    secondary: 'bg-secondary text-white',
    accent: 'bg-accent text-gray-900',
    outline: 'bg-transparent border border-primary text-primary',
    muted: 'bg-gray-100 text-gray-600',
};

const sizeStyles: Record<BadgeSize, string> = {
    sm: 'px-2 py-0.5 text-xs gap-1',
    md: 'px-2.5 py-1 text-sm gap-1.5',
    lg: 'px-3 py-1.5 text-base gap-1.5',
};

const iconSizes: Record<BadgeSize, string> = {
    sm: '12',
    md: '14',
    lg: '16',
};

const badgeClass = computed(() =>
    cn(
        'inline-flex items-center rounded-full font-medium',
        variantStyles[props.variant],
        sizeStyles[props.size],
        props.class,
    ),
);

const iconSize = computed(() => iconSizes[props.size]);
</script>

<template>
    <span :class="badgeClass">
        <Icon v-if="icon" :icon="icon" :width="iconSize" :height="iconSize" class="shrink-0" />
        <slot />
    </span>
</template>
