<script setup lang="ts">
import Sidebar from '@/components/Sidebar.vue';
import TopBar from '@/components/TopBar.vue';
import NuxtWrapper from './NuxtWrapper.vue';
</script>

<template>
    <div class="flex h-screen">
        <Sidebar />
        <NuxtWrapper>
            <div class="flex h-full flex-col">
                <TopBar />
                <main class="flex-1 overflow-auto bg-[#EEEBEB] px-8 py-10">
                    <slot />
                </main>
            </div>
        </NuxtWrapper>
    </div>
</template>
