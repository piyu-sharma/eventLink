<script setup lang="ts">
import { Icon } from '@iconify/vue';

interface Props {
    message: string;
    icon?: string;
    bgColor?: string;
}

withDefaults(defineProps<Props>(), {
    icon: 'mdi:bell',
    bgColor: '#CA471E',
});
</script>

<template>
    <div class="-mx-[40px] flex items-center gap-2 px-[40px] py-[10px]" :style="{ backgroundColor: bgColor }">
        <Icon :icon="icon" class="h-6 w-6 text-white" />
        <span class="text-white">{{ message }}</span>
    </div>
</template>
