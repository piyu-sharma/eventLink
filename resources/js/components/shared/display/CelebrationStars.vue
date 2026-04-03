<script setup lang="ts">
import { Icon } from '@iconify/vue';
import { computed } from 'vue';

interface Props {
    size?: 'sm' | 'lg';
}

const props = withDefaults(defineProps<Props>(), {
    size: 'lg',
});

const sideSize = computed(() => (props.size === 'sm' ? 40 : 67));
const centerSize = computed(() => (props.size === 'sm' ? 60 : 101));
</script>

<template>
    <div class="flex items-end gap-0">
        <Icon icon="material-symbols:star-rate" class="text-accent" :width="sideSize" :height="sideSize" />
        <Icon icon="material-symbols:stars" class="text-accent" :width="centerSize" :height="centerSize" />
        <Icon icon="material-symbols:star-rate" class="text-accent" :width="sideSize" :height="sideSize" />
    </div>
</template>
