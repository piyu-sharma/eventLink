<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import { Icon } from '@iconify/vue';
import BannerUploadModal from '@/components/features/organiser/BannerUploadModal.vue';
import { computed, ref } from 'vue';

interface Event {
    id: string;
    name: string;
    slug: string;
    status: string;
    start_date: string;
    end_date: string;
}

interface Approver {
    id: string;
    name: string;
    email: string;
    avatar?: string;
}

interface Organization {
    id: string;
    slug: string;
    name: string;
    logo_url?: string;
}

interface Props {
    approver?: Approver | null;
    organization: Organization;
    events?: Event[];
}

const props = defineProps<Props>();

const bannerModalRef = ref<InstanceType<typeof BannerUploadModal> | null>(null);
const currentBanner = ref<string>('');

const activeEvents = computed(() => {
    return props.events?.filter((event) => event.status === 'ongoing') || [];
});

const upcomingEvents = computed(() => {
    return props.events?.filter((event) => event.status === 'upcoming') || [];
});

const completedEvents = computed(() => {
    return props.events?.filter((event) => event.status === 'completed') || [];
});

// Get the earliest active/upcoming event start date
const earliestEventDate = computed(() => {
    const allActiveUpcoming = [...activeEvents.value, ...upcomingEvents.value];
    if (allActiveUpcoming.length === 0) return null;

    // Sort by start_date and get first
    const sorted = allActiveUpcoming.sort((a, b) => {
        return new Date(a.start_date).getTime() - new Date(b.start_date).getTime();
    });

    return sorted[0]?.start_date;
});

// Get the latest event end date
const latestEventDate = computed(() => {
    const allEvents = props.events || [];
    if (allEvents.length === 0) return null;

    // Sort by end_date descending and get first
    const sorted = allEvents.sort((a, b) => {
        return new Date(b.end_date).getTime() - new Date(a.end_date).getTime();
    });

    return sorted[0]?.end_date;
});

// Format date for display (e.g., "20 Mar 26")
const formatDate = (dateString: string | null) => {
    if (!dateString) return '-';
    const date = new Date(dateString);
    const day = date.getDate();
    const month = date.toLocaleDateString('en-US', { month: 'short' });
    const year = date.getFullYear().toString().slice(-2);
    return `${day} ${month} ${year}`;
};

// Format time for display (e.g., "Friday, 11:32 am")
const formatTime = (dateString: string | null) => {
    if (!dateString) return '-';
    const date = new Date(dateString);
    const dayName = date.toLocaleDateString('en-US', { weekday: 'long' });
    const time = date.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
    return `${dayName}, ${time}`;
};

const handleEditBanner = () => {
    bannerModalRef.value?.openModal();
};

const handleBannerUpdate = (url: string) => {
    currentBanner.value = url;
    // TODO: Save to backend via API
    console.log('Approver banner updated:', url);
};
</script>

<template>
    <div class="flex min-h-[300px] w-full gap-5">
        <!-- Left Column: Gradient Card with Organization Name -->
        <div class="relative flex flex-1 items-center justify-center rounded-[20px] shadow-1 overflow-hidden">
            <!-- Banner Image or Gradient -->
            <img
                v-if="currentBanner"
                :src="currentBanner"
                :alt="organization.name"
                class="absolute inset-0 h-full w-full object-cover"
            />
            <div
                v-else
                class="absolute inset-0 bg-gradient-to-r from-primary to-secondary"
            ></div>

            <!-- Organization Name Overlay -->
            <h1 class="relative z-10 text-center text-5xl font-bold text-white">
                {{ organization.name }}
            </h1>

            <!-- Edit Banner Button -->
            <button
                class="absolute right-4 top-4 z-10 flex items-center gap-2 rounded-full bg-white/90 px-4 py-2 text-sm font-medium text-gray-700 shadow-md transition-all hover:bg-white hover:shadow-lg"
                @click="handleEditBanner"
            >
                <Icon icon="mdi:pencil" class="h-4 w-4" />
                <span>Edit Banner</span>
            </button>
        </div>

        <!-- Right Column: Info Panel -->
        <div class="flex w-[510px] shrink-0 flex-col rounded-[20px] shadow-1">
            <div class="flex flex-col gap-2.5 p-5">
                <div class="flex items-center justify-between">
                    <span class="text-[14px] text-[#777777]">Event Details</span>
                    <Button leading-icon="mdi:pencil" variant="primary" size="sm" class="rounded-full bg-accent font-normal text-gray-900">Edit</Button>
                </div>

                <div class="space-y-2">
                    <h1 class="text-[20px] font-medium text-black">
                        {{ organization.name }}
                    </h1>
                    <p class="line-clamp-4 text-sm leading-tight">
                        {{ approver?.name || 'Organization Approver Dashboard' }}
                    </p>
                </div>

                <!-- Social Icons -->
                <div class="mt-2.5 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <!-- Facebook -->
                        <div class="h-[28px] w-[28px]">
                            <img src="/storage/icons/social/facebook-gray.svg" alt="Facebook" class="h-full w-full" />
                        </div>

                        <!-- LinkedIn -->
                        <div class="h-[28px] w-[28px]">
                            <img src="/storage/icons/social/linkedin-gray.svg" alt="LinkedIn" class="h-full w-full" />
                        </div>

                        <!-- Instagram -->
                        <div class="h-[28px] w-[28px]">
                            <img src="/storage/icons/social/instagram-gray.svg" alt="Instagram" class="h-full w-full" />
                        </div>

                        <!-- Twitter/X -->
                        <div class="h-[28px] w-[28px]">
                            <img src="/storage/icons/social/x-gray.svg" alt="X (Twitter)" class="h-full w-full" />
                        </div>

                        <!-- Google -->
                        <div class="h-[28px] w-[28px]">
                            <img src="/storage/icons/social/google-gray.svg" alt="Google" class="h-full w-full" />
                        </div>

                        <!-- WhatsApp -->
                        <div class="h-[28px] w-[28px]">
                            <img src="/storage/icons/social/whatsapp-gray.svg" alt="WhatsApp" class="h-full w-full" />
                        </div>
                    </div>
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
                                    <span class="text-[18px] font-medium">{{ formatDate(earliestEventDate) }}</span>
                                </div>
                                <span class="text-xs text-black">Starting {{ formatTime(earliestEventDate) }}</span>
                            </div>

                            <!-- End Date -->
                            <div class="flex flex-1 flex-col justify-between rounded-[10px] bg-white p-[10px]">
                                <div class="flex items-center gap-[10px]">
                                    <Icon icon="mdi:calendar" class="h-6 w-6" />
                                    <span class="text-[18px] font-medium">{{ formatDate(latestEventDate) }}</span>
                                </div>
                                <span class="text-xs text-black">Ending {{ formatTime(latestEventDate) }}</span>
                            </div>
                        </div>

                        <!-- Location -->
                        <div class="mt-2.5 flex items-center gap-2 rounded-xl bg-white p-3">
                            <Icon icon="mdi:map-marker" class="h-6 w-6 flex-shrink-0" />
                            <span class="text-sm">{{ organization.name }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Banner Upload Modal -->
    <BannerUploadModal
        ref="bannerModalRef"
        title="Select a banner for the organization"
        :current-banner="currentBanner"
        @update:banner="handleBannerUpdate"
    />
</template>
