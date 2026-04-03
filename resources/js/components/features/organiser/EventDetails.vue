<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import { Icon } from '@iconify/vue';
import BannerUploadModal from '@/components/features/organiser/BannerUploadModal.vue';
import { ref } from 'vue';

interface ContactLink {
    platform: string;
    link: string;
}

interface Props {
    name: string;
    description: string;
    startDate: string;
    startTime: string;
    endDate: string;
    endTime: string;
    location: string;
    team: string[];
    contactLinks?: ContactLink[];
    coverImage?: string;
    involvementTypes?: string[];
}

const props = defineProps<Props>();

const bannerModalRef = ref<InstanceType<typeof BannerUploadModal> | null>(null);
const currentBanner = ref(props.coverImage || '');

const getContactLink = (platform: string): string | null => {
    const link = props.contactLinks?.find((l) => l.platform.toLowerCase() === platform.toLowerCase());
    return link?.link || null;
};

const hasContactLink = (platform: string): boolean => {
    return getContactLink(platform) !== null;
};

const handleEditBanner = () => {
    bannerModalRef.value?.openModal();
};

const handleBannerUpdate = (url: string) => {
    currentBanner.value = url;
    // TODO: Save to backend via API
    console.log('Banner updated:', url);
};
</script>

<template>
    <div class="flex min-h-[300px] w-full gap-5">
        <!-- Left Column: Cover Image -->
        <div class="relative flex-1">
            <img v-if="currentBanner" :src="currentBanner" :alt="name" class="h-full w-full rounded-[20px] object-cover shadow-1" />
            <div v-else class="flex h-full w-full items-center justify-center rounded-[20px] bg-eventlink p-8 shadow-1">
                <h2 class="text-center text-3xl font-bold text-white">{{ name }}</h2>
            </div>

            <!-- Edit Banner Button -->
            <button
                class="absolute right-4 top-4 flex items-center gap-2 rounded-full bg-white/90 px-4 py-2 text-sm font-medium text-gray-700 shadow-md transition-all hover:bg-white hover:shadow-lg"
                @click="handleEditBanner"
            >
                <Icon icon="mdi:pencil" class="h-4 w-4" />
                <span>Edit Banner</span>
            </button>
        </div>

        <!-- Right Column: Details Panel -->
        <div class="flex w-[510px] shrink-0 flex-col rounded-[20px] shadow-1">
            <div class="flex flex-col gap-2.5 p-5">
                <div class="flex items-center justify-between">
                    <span class="text-[14px] text-[#777777]">Event Details</span>
                    <Button leading-icon="mdi:edit" variant="primary" size="sm" class="rounded-full bg-accent font-normal text-gray-900">Edit</Button>
                </div>

                <div class="space-y-2">
                    <h1 class="text-[20px] font-medium text-black">
                        {{ name }}
                    </h1>
                    <p class="line-clamp-4 text-sm leading-tight">
                        {{ description }}
                    </p>
                </div>

                <!-- Social Icons -->
                <div class="mt-2.5 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <!-- Facebook -->
                        <a
                            v-if="hasContactLink('facebook')"
                            :href="getContactLink('facebook')!"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="block h-[28px] w-[28px] cursor-pointer transition-opacity hover:opacity-80"
                        >
                            <img src="/storage/icons/social/facebook-gradient.svg" alt="Facebook" class="h-full w-full" />
                        </a>
                        <div v-else class="h-[28px] w-[28px]">
                            <img src="/storage/icons/social/facebook-gray.svg" alt="Facebook" class="h-full w-full" />
                        </div>

                        <!-- LinkedIn -->
                        <a
                            v-if="hasContactLink('linkedin')"
                            :href="getContactLink('linkedin')!"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="block h-[28px] w-[28px] cursor-pointer transition-opacity hover:opacity-80"
                        >
                            <img src="/storage/icons/social/linkedin-gradient.svg" alt="LinkedIn" class="h-full w-full" />
                        </a>
                        <div v-else class="h-[28px] w-[28px]">
                            <img src="/storage/icons/social/linkedin-gray.svg" alt="LinkedIn" class="h-full w-full" />
                        </div>

                        <!-- Instagram -->
                        <a
                            v-if="hasContactLink('instagram')"
                            :href="getContactLink('instagram')!"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="block h-[28px] w-[28px] cursor-pointer transition-opacity hover:opacity-80"
                        >
                            <img src="/storage/icons/social/instagram-gradient.svg" alt="Instagram" class="h-full w-full" />
                        </a>
                        <div v-else class="h-[28px] w-[28px]">
                            <img src="/storage/icons/social/instagram-gray.svg" alt="Instagram" class="h-full w-full" />
                        </div>

                        <!-- Twitter/X -->
                        <a
                            v-if="hasContactLink('twitter')"
                            :href="getContactLink('twitter')!"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="block h-[28px] w-[28px] cursor-pointer transition-opacity hover:opacity-80"
                        >
                            <img src="/storage/icons/social/x-gradient.svg" alt="X (Twitter)" class="h-full w-full" />
                        </a>
                        <div v-else class="h-[28px] w-[28px]">
                            <img src="/storage/icons/social/x-gray.svg" alt="X (Twitter)" class="h-full w-full" />
                        </div>

                        <!-- Google -->
                        <a
                            v-if="hasContactLink('google')"
                            :href="getContactLink('google')!"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="block h-[28px] w-[28px] cursor-pointer transition-opacity hover:opacity-80"
                        >
                            <img src="/storage/icons/social/google-gradient.svg" alt="Google" class="h-full w-full" />
                        </a>
                        <div v-else class="h-[28px] w-[28px]">
                            <img src="/storage/icons/social/google-gray.svg" alt="Google" class="h-full w-full" />
                        </div>

                        <!-- WhatsApp -->
                        <a
                            v-if="hasContactLink('whatsapp')"
                            :href="getContactLink('whatsapp')!"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="block h-[28px] w-[28px] cursor-pointer transition-opacity hover:opacity-80"
                        >
                            <img src="/storage/icons/social/whatsapp-gradient.svg" alt="WhatsApp" class="h-full w-full" />
                        </a>
                        <div v-else class="h-[28px] w-[28px]">
                            <img src="/storage/icons/social/whatsapp-gray.svg" alt="WhatsApp" class="h-full w-full" />
                        </div>
                    </div>

                    <!-- <div v-if="involvementTypes && involvementTypes.length > 0" class="flex items-center gap-2">
                        <div v-for="(type, index) in involvementTypes" :key="index" class="rounded-full bg-eventlink px-2 py-0.5">
                            <span class="text-[12px] text-white">{{ type }}</span>
                        </div>
                    </div> -->
                </div>
            </div>

            <div class="h-full rounded-b-[20px] bg-eventlink p-5">
                <div class="flex gap-2.5">
                    <div class="flex h-full flex-1 flex-col">
                        <div class="flex gap-2.5">
                            <!-- Start Date -->
                            <div class="flex flex-1 flex-col justify-between rounded-[10px] bg-white p-[10px]">
                                <div class="flex items-center gap-[10px]">
                                    <Icon icon="mdi:calendar" class="h-6 w-6" />
                                    <span class="text-[18px] font-medium">{{ startDate }}</span>
                                </div>
                                <span class="text-xs text-black">Starting {{ startTime }}</span>
                            </div>

                            <!-- End Date -->
                            <div class="flex flex-1 flex-col justify-between rounded-[10px] bg-white p-[10px]">
                                <div class="flex items-center gap-[10px]">
                                    <Icon icon="mdi:calendar" class="h-6 w-6" />
                                    <span class="text-[18px] font-medium">{{ endDate }}</span>
                                </div>
                                <span class="text-xs text-black">Ending {{ endTime }}</span>
                            </div>
                        </div>

                        <!-- Location -->
                        <div class="mt-2.5 flex items-center gap-2 rounded-xl bg-white p-3">
                            <Icon icon="mdi:map-marker" class="h-6 w-6 flex-shrink-0" />
                            <span class="text-sm">{{ location }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Banner Upload Modal -->
    <BannerUploadModal
        ref="bannerModalRef"
        title="Select a banner for the event"
        :current-banner="currentBanner"
        @update:banner="handleBannerUpdate"
    />
</template>
