<script setup lang="ts">
import type { BizSeedHighlight } from '@/types/bizseed';
import DragCarousel from './DragCarousel.vue';

interface Props {
    title: string;
    description: string;
    highlights: BizSeedHighlight[];
    primaryButtonText?: string;
    secondaryButtonText?: string;
    onPrimaryClick?: () => void;
    onSecondaryClick?: () => void;
}

withDefaults(defineProps<Props>(), {
    primaryButtonText: 'สมัครเข้าร่วมค่าย',
    secondaryButtonText: 'ดูรายละเอียดกิจกรรม',
});
</script>

<template>
    <div class="relative overflow-hidden bg-[#291D7B]">
        <div class="py-10 md:py-20">
            <div class="flex flex-col gap-8 lg:flex-row lg:gap-[5px]">
                <!-- Event Highlights Text - Left Side -->
                <div
                    class="relative z-20 flex flex-col justify-between px-4 py-6 md:px-12 lg:w-[45%] lg:max-w-[750px] lg:min-w-[750px] lg:px-40 lg:py-10"
                >
                    <div class="flex flex-col">
                        <span class="text-[28px] font-medium text-white sm:text-[34px] lg:text-[38px]">{{ title }}</span>
                        <span class="mt-2 text-[14px] font-light text-white sm:mt-3 sm:text-[18px] lg:text-[22px]">
                            {{ description }}
                        </span>
                    </div>
                    <div class="mt-4 flex flex-row gap-2 sm:mt-5 sm:gap-3 md:justify-start">
                        <UButton :ui="{ base: `bg-white text-[#6F38F1] text-sm sm:text-base w-fit` }" @click="onPrimaryClick">
                            {{ primaryButtonText }}
                        </UButton>
                        <UButton :ui="{ base: `bg-white text-[#6F38F1] text-sm sm:text-base w-fit` }" @click="onSecondaryClick">
                            {{ secondaryButtonText }}
                        </UButton>
                    </div>
                </div>

                <!-- Scrollable Carousel - Right Side -->
                <div class="relative z-10 flex-1 overflow-hidden">
                    <DragCarousel gap="gap-4 sm:gap-5 lg:gap-6" padding="pr-4 pl-4 sm:pr-8 sm:pl-8 md:pr-12 md:pl-12 lg:pr-20 lg:pl-0">
                        <div
                            v-for="(highlight, index) in highlights"
                            :key="highlight.id"
                            class="relative flex h-[160px] w-[280px] flex-shrink-0 flex-col justify-end rounded-[20px] bg-white sm:h-[280px] sm:w-[320px] lg:h-[380px] lg:w-[400px]"
                        >
                            <img :src="highlight.image" class="pointer-events-none h-full w-full rounded-[20px] object-cover" draggable="false" />
                            <div
                                class="pointer-events-none absolute flex h-full w-full items-end rounded-[20px] bg-gradient-to-b from-transparent to-black/30 p-2 sm:p-3"
                            >
                                <div class="rounded-[10px] bg-white/20 px-2 py-1 text-white backdrop-blur-sm sm:px-2.5 lg:px-4 lg:py-2">
                                    <span class="text-sm font-medium sm:text-base lg:text-3xl">{{ String(index + 1).padStart(2, '0') }}</span>
                                    <span class="ml-1 text-sm sm:ml-1.5 sm:text-base lg:text-3xl">{{ highlight.label }}</span>
                                </div>
                            </div>
                        </div>
                    </DragCarousel>
                </div>
            </div>
        </div>
    </div>
</template>
