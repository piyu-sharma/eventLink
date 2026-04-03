<script setup lang="ts">
interface Props {
    title: string;
    benefits: string[];
}

defineProps<Props>();
</script>

<template>
    <div class="px-4 py-6 md:px-12 lg:px-40 lg:py-20">
        <span class="text-[28px] font-medium sm:text-[36px] lg:text-[48px]">{{ title }}</span>
        <div class="grid grid-cols-2 gap-4 mt-6 sm:mt-8 sm:gap-6 lg:mt-10 lg:grid-cols-4 lg:gap-10">
            <div
                v-for="(benefit, index) in benefits"
                :key="index"
                class="flex items-center justify-center rounded-[10px] p-6 text-center text-[16px] shadow-[0_5px_25px_0_rgba(0,0,0,0.15)] sm:p-8 lg:p-10 lg:text-[24px]"
            >
                {{ benefit }}
            </div>
        </div>
    </div>
</template>
