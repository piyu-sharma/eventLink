<script setup lang="ts">
import type { BizSeedFooterInfo, BizSeedSocialLink } from '@/types/bizseed';
import { computed } from 'vue';

interface Props {
    companyInfo: BizSeedFooterInfo;
    socialLinks: BizSeedSocialLink[];
    navigationLinks: string[];
}

const props = defineProps<Props>();

const googleMapsApiKey = import.meta.env.VITE_GOOGLE_MAPS_API_KEY;

const hasCoordinates = computed(() => {
    return props.companyInfo.latitude !== undefined && props.companyInfo.longitude !== undefined;
});

const staticMapUrl = computed(() => {
    if (!hasCoordinates.value || !googleMapsApiKey) {
        return null;
    }

    const { latitude, longitude } = props.companyInfo;
    const zoom = 15;
    const size = '600x400';
    const markerColor = 'purple'; // Use named color instead of hex

    return `https://maps.googleapis.com/maps/api/staticmap?center=${latitude},${longitude}&zoom=${zoom}&size=${size}&markers=color:${markerColor}%7C${latitude},${longitude}&key=${googleMapsApiKey}`;
});

const googleMapsLink = computed(() => {
    if (!hasCoordinates.value) {
        return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(props.companyInfo.address)}`;
    }

    const { latitude, longitude } = props.companyInfo;
    return `https://www.google.com/maps/search/?api=1&query=${latitude},${longitude}`;
});
</script>

<template>
    <div class="bg-[#291D7B] px-4 py-6 md:px-12 lg:px-40 lg:py-20">
        <div class="flex flex-col gap-8 lg:flex-row lg:gap-10">
            <!-- Company Info Section -->
            <div class="flex flex-col gap-4 sm:gap-5 lg:max-w-[500px]">
                <span class="text-[20px] font-medium text-white sm:text-[24px] lg:text-[28px]">{{ companyInfo.companyName }}</span>
                <span class="flex flex-col text-[14px] font-light text-white sm:text-[16px] lg:text-[22px]">
                    <span>{{ companyInfo.address }}</span>
                </span>
                <span class="flex flex-col text-[14px] font-light text-white sm:text-[16px] lg:text-[22px]">
                    <span>Tel: {{ companyInfo.phone }}</span>
                    <span>Email: {{ companyInfo.email }}</span>
                </span>
                <div class="flex flex-row flex-wrap gap-3 sm:gap-4">
                    <a
                        v-for="link in socialLinks"
                        :key="link.id"
                        :href="link.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="h-[24px] w-[24px] sm:h-[28px] sm:w-[28px]"
                    >
                        <img :src="link.iconUrl" :alt="link.platform" class="h-full w-full object-contain" />
                    </a>
                </div>
            </div>
            bu

            <!-- Navigation Links Section -->
            <!-- <div class="flex flex-col gap-3 sm:gap-4 lg:flex-1 lg:gap-6">
                <span v-for="(link, index) in navigationLinks" :key="index" class="text-[18px] font-medium text-white sm:text-[20px] lg:text-[28px]">
                    {{ link }}
                </span>
            </div> -->

            <!-- Map Section -->
            <!-- <div class="flex flex-col lg:flex-1">
                <a
                    v-if="staticMapUrl"
                    :href="googleMapsLink"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="block h-[200px] overflow-hidden rounded-[10px] sm:h-[250px] lg:h-full lg:min-h-[300px]"
                >
                    <img
                        :src="staticMapUrl"
                        :alt="`Map of ${companyInfo.address}`"
                        class="h-full w-full object-cover transition-opacity hover:opacity-90"
                    />
                </a>
                <div v-else class="flex h-[200px] items-center justify-center rounded-[10px] bg-white sm:h-[250px] lg:h-full lg:min-h-[300px]">
                    <div class="flex flex-col items-center gap-2 text-center text-gray-500">
                        <Icon icon="material-symbols:pin-drop-outline" class="h-12 w-12" />
                        <span class="text-sm">{{ companyInfo.address }}</span>
                    </div>
                </div>
            </div> -->
        </div>
    </div>
</template>
