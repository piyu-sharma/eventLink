<script setup lang="ts">
import type { BizSeedSpeaker } from '@/types/bizseed';

interface Props {
    title: string;
    speakers: BizSeedSpeaker[];
}

defineProps<Props>();
</script>

<template>
    <div class="px-4 py-6 md:px-12 lg:px-40 lg:py-20">
        <span class="text-[28px] font-medium sm:text-[36px] lg:text-[48px]">{{ title }}</span>
        <div
            class="mt-6 grid grid-cols-1 gap-6 rounded-[15px] bg-[#291D7B] px-6 py-8 sm:mt-8 sm:gap-8 sm:rounded-[20px] sm:px-10 sm:py-10 lg:mt-10 lg:grid-cols-4 lg:px-14 lg:py-12"
        >
            <div v-for="speaker in speakers" :key="speaker.id" class="flex flex-col items-center justify-center">
                <div class="h-[140px] w-[140px] sm:h-[160px] sm:w-[160px] lg:h-[188px] lg:w-[188px]">
                    <img
                        class="h-full w-full rounded-[20px] object-cover sm:rounded-[25px] lg:rounded-[30px]"
                        :src="speaker.photoUrl"
                        :alt="speaker.name"
                    />
                </div>
                <div class="flex flex-col items-center py-2 sm:py-3">
                    <span class="text-[20px] text-white sm:text-[24px] lg:text-[28px]">{{ speaker.name }}</span>
                    <span class="text-[14px] text-white sm:text-[16px] lg:text-[18px]">{{ speaker.title }}</span>
                    <span class="max-w-[200px] text-center text-[12px] font-light text-white sm:text-[14px] lg:text-base">
                        {{ speaker.description }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>
