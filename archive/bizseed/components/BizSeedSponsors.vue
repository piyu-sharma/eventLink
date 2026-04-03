<script setup lang="ts">
import type { BizSeedPartner, BizSeedSponsor } from '@/types/bizseed';

interface Props {
    title: string;
    sponsors: BizSeedSponsor[];
    partners: BizSeedPartner[];
    ctaButtonText?: string;
    ctaHref?: string;
}

const props = withDefaults(defineProps<Props>(), {
    ctaButtonText: 'Register Now!',
    ctaHref: '/events/bizseed/ticket',
});
</script>

<template>
    <div class="px-4 py-6 md:px-12 lg:px-40 lg:py-20">
        <span class="text-[28px] font-medium sm:text-[36px] lg:text-[48px]">{{ title }}</span>
        <div class="flex flex-col gap-4 mt-6 sm:mt-8 sm:gap-6 lg:mt-10 lg:flex-row lg:gap-8">
            <!-- Sponsors Card -->
            <div
                class="flex flex-1 flex-col items-center gap-4 rounded-[15px] bg-white p-6 shadow-[0_5px_25px_0_rgba(0,0,0,0.15)] sm:gap-6 sm:rounded-[20px] sm:p-10 lg:gap-8 lg:p-15"
            >
                <span class="text-[20px] font-medium text-[#291D7B] sm:text-[24px] lg:text-[32px]">Sponsors</span>
                <div class="flex flex-col items-center justify-center gap-4 sm:flex-row sm:gap-6 lg:gap-14">
                    <a v-for="sponsor in sponsors" :key="sponsor.id" :href="sponsor.websiteUrl" target="_blank" rel="noopener noreferrer">
                        <img
                            :src="sponsor.logoUrl"
                            class="h-auto w-[140px] cursor-pointer object-contain sm:w-[160px] lg:w-[200px]"
                            :alt="sponsor.name"
                        />
                    </a>
                </div>
            </div>

            <!-- Team and Partners Card -->
            <div
                class="flex flex-1 flex-col items-center gap-4 rounded-[15px] bg-white p-6 shadow-[0_5px_25px_0_rgba(0,0,0,0.15)] sm:gap-6 sm:rounded-[20px] sm:p-10 lg:gap-8 lg:p-15"
            >
                <span class="text-[20px] font-medium text-[#291D7B] sm:text-[24px] lg:text-[32px]">Team and Partners</span>
                <div class="flex flex-col items-center justify-center gap-4 sm:gap-5 lg:gap-6">
                    <a v-for="partner in partners.slice(0, 1)" :key="partner.id" :href="partner.websiteUrl" target="_blank" rel="noopener noreferrer">
                        <img
                            :src="partner.logoUrl"
                            class="h-auto w-[240px] cursor-pointer object-contain sm:w-[280px] lg:w-[380px]"
                            :alt="partner.name"
                        />
                    </a>
                    <div class="flex flex-col items-center gap-6 sm:flex-row sm:gap-6 lg:gap-8">
                        <a
                            v-for="partner in partners.slice(1)"
                            :key="partner.id"
                            :href="partner.websiteUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <img
                                :src="partner.logoUrl"
                                class="h-auto w-[160px] cursor-pointer object-contain sm:w-[180px] lg:w-[240px]"
                                :alt="partner.name"
                            />
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <UButton
            class="w-full mt-10 cursor-pointer md:mt-14"
            :ui="{ base: 'bg-[#6F38F1] justify-center rounded-[10px] md:text-[24px] text-[18px]' }"
            :href="ctaHref"
        >
            {{ ctaButtonText }}
        </UButton>
    </div>
</template>
