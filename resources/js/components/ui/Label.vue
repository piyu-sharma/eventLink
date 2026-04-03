<script setup lang="ts">
import { cn } from '@/lib/utils';
import { computed } from 'vue';

interface LabelProps {
    for?: string;
    size?: string;
    class?: string;
}

const props = defineProps<LabelProps>();

const labelClass = computed(() => cn(props.class, 'mb-1'));
</script>

<template>
    <label :for="for" :class="labelClass">
        <slot />
    </label>
</template>
