<script setup lang="ts">
import NuxtWrapper from '@/layouts/NuxtWrapper.vue';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div class="relative flex h-svh flex-col items-center justify-center overflow-hidden bg-eventlink">
        <img src="/storage/backgrounds/eventlink-bg-icon.svg" alt="EventLink Logo" class="absolute inset-0 z-0 h-full w-full scale-110 object-cover" />
        <NuxtWrapper>
            <div class="z-30">
                <slot />
            </div>
        </NuxtWrapper>
    </div>
</template>
