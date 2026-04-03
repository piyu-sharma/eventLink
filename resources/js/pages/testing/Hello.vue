<script setup lang="ts">
import NuxtWrapper from '@/layouts/NuxtWrapper.vue';
</script>

<template>
    <NuxtWrapper>
        <div class="flex h-screen flex-col items-center justify-center gap-6 bg-gray-100">
            <h1 class="text-4xl font-bold text-gray-800">Hello World</h1>
            <img
                src="https://cataas.com/cat"
                alt="A random cat"
                class="h-64 w-64 rounded-lg object-cover shadow-lg"
            />
        </div>
    </NuxtWrapper>
</template>
