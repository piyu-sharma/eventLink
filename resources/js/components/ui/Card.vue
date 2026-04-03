<script setup lang="ts">
import { cn } from '@/lib/utils';
import type { ClassValue } from 'clsx';
import { computed } from 'vue';

interface CardProps {
    class?: ClassValue;
}

const props = defineProps<CardProps>();

const cardClass = computed(() =>
    cn('rounded-[20px] bg-white p-[10px] shadow-[0_5px_25px_0_rgba(0,0,0,0.15)] overflow-scroll scrollbar-hide', props.class),
);
</script>

<template>
    <div :class="cardClass">
        <slot />
    </div>
</template>
