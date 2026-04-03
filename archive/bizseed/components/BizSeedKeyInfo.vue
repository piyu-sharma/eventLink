<script setup lang="ts">
interface Props {
    title: string;
    infoItems: string[];
}

defineProps<Props>();
</script>

<template>
    <div class="px-4 py-6 md:px-12 lg:px-40 lg:py-20">
        <span class="text-[28px] font-medium sm:text-[36px] lg:text-[48px]">{{ title }}</span>
        <div class="mt-6 flex flex-col gap-3 text-[14px] font-light sm:mt-8 sm:gap-4 sm:text-[18px] lg:mt-10 lg:gap-10 lg:text-[24px]">
            <span v-for="(item, index) in infoItems" :key="index">
                {{ item }}
            </span>
        </div>
    </div>
</template>
