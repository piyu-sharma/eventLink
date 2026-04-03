<script setup lang="ts">
interface Props {
    bannerImage: string;
    eventName: string;
}

defineProps<Props>();
</script>

<template>
    <div class="relative grow overflow-hidden rounded-[20px] shadow-md">
        <img :src="bannerImage" :alt="eventName" class="h-full w-full object-cover" />
        <div class="absolute inset-0 bg-black/30"></div>
    </div>
</template>
