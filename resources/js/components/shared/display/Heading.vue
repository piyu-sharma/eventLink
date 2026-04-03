<script setup lang="ts">
import { cn } from '@/lib/utils';
import { computed } from 'vue';

interface Props {
    title: string;
    description?: string;
    size?: 'sm' | 'md' | 'lg';
}

const props = withDefaults(defineProps<Props>(), {
    size: 'lg',
});

const sizeConfig = {
    sm: {
        wrapper: 'mb-4',
        heading: 'text-base font-medium mb-0.5',
        tag: 'h4',
    },
    md: {
        wrapper: 'mb-6 space-y-0.5',
        heading: 'text-lg font-semibold tracking-tight',
        tag: 'h3',
    },
    lg: {
        wrapper: 'mb-8 space-y-0.5',
        heading: 'text-xl font-semibold tracking-tight',
        tag: 'h2',
    },
};

const config = computed(() => sizeConfig[props.size]);
</script>

<template>
    <component :is="size === 'sm' ? 'header' : 'div'" :class="cn(config.wrapper)">
        <component :is="config.tag" :class="cn(config.heading)">{{ title }}</component>
        <p v-if="description" class="text-muted-foreground text-sm">
            {{ description }}
        </p>
    </component>
</template>
