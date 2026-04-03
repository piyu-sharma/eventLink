<script setup lang="ts">
import Avatar from '@/components/ui/Avatar.vue';
import CountsSkeleton from '@/components/ui/CountsSkeleton.vue';
import { getInitials } from '@/composables/useInitials';
import { Icon } from '@iconify/vue';
import { Deferred, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

interface Role {
    name: string;
    requires_verification: boolean;
}

interface ContactLink {
    platform: string;
    url: string;
}

interface ContactCardProps {
    userData?: {
        full_name?: string;
        avatar_path?: string | null;
        display_name: string;
        job_title?: string;
        organization?: string;
        based_location?: string;
        roles?: Role[];
        events_count?: number;
        connections_count?: number;
    };
    contactLinks?: ContactLink[];
    colorGradient?: string;
    variant?: number;
    useGlobalCounts?: boolean;
}

const props = withDefaults(defineProps<ContactCardProps>(), {
    colorGradient: 'linear-gradient(90deg, #4B2976 18%, #B53A70 100%)',
    variant: 1,
    useGlobalCounts: false,
});

const page = usePage<{
    userCounts?: { events_count: number; connections_count: number };
}>();

const globalCounts = computed(() => page.props.userCounts);

const displayRoles = () => {
    return props.userData?.roles?.slice(0, 2) ?? [];
};

// Mapping from platform name to Iconify icon name
const platformIconMap: Record<string, string> = {
    Facebook: 'mdi:facebook',
    Linkedin: 'mdi:linkedin',
    'X (Twitter)': 'ri:twitter-x-fill',
    YouTube: 'mdi:youtube',
    Email: 'mdi:email',
    Phone: 'mdi:phone',
};

// Extract colors from gradient string for SVG gradient
const gradientColors = computed(() => {
    // Parse "linear-gradient(90deg, #4B2976 18%, #B53A70 100%)" to extract hex colors
    const matches = props.colorGradient.match(/#[A-Fa-f0-9]{6}/g);
    return {
        start: matches?.[0] ?? '#4B2976',
        end: matches?.[1] ?? '#B53A70',
    };
});

// Fixed gradient ID - scoped CSS ensures no conflicts
const gradientId = 'social-icon-gradient';

// Sanitize and format URL with proper protocol (defense-in-depth against XSS)
const formatUrl = (platform: string, url: string): string => {
    if (!url) return '#';

    // Block dangerous URL schemes
    const lowerUrl = url.toLowerCase().trim();
    const dangerousSchemes = ['javascript:', 'data:', 'vbscript:', 'file:', 'blob:'];
    if (dangerousSchemes.some((scheme) => lowerUrl.startsWith(scheme))) {
        return '#';
    }

    if (platform === 'Email') {
        // Validate email format before creating mailto link
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(url) ? `mailto:${url}` : '#';
    }

    if (platform === 'Phone') {
        // Only allow digits, spaces, dashes, plus, parentheses in phone numbers
        const phoneRegex = /^[\d\s\-\+\(\)]+$/;
        return phoneRegex.test(url) ? `tel:${url.replace(/\s/g, '')}` : '#';
    }

    // For social URLs, ensure https:// prefix
    if (!url.startsWith('http://') && !url.startsWith('https://')) {
        return `https://${url}`;
    }

    return url;
};

// Supported contact link platforms
const socialPlatforms = ['Facebook', 'Linkedin', 'X (Twitter)', 'YouTube', 'Email', 'Phone'];

const displayContactLinks = computed(() => {
    if (!props.contactLinks || props.contactLinks.length === 0) {
        return [];
    }
    return props.contactLinks.filter((link) => socialPlatforms.includes(link.platform));
});
</script>

<template>
    <div class="flex w-full flex-col gap-5 rounded-[20px] bg-white p-5 shadow-[0_5px_25px_0_rgba(0,0,0,0.15)]">
        <!-- Hidden SVG for gradient definitions - used by social icons -->
        <svg width="0" height="0" class="absolute" aria-hidden="true">
            <defs>
                <linearGradient :id="gradientId" x1="0%" y1="0%" x2="100%" y2="0%">
                    <stop offset="18%" :stop-color="gradientColors.start" />
                    <stop offset="100%" :stop-color="gradientColors.end" />
                </linearGradient>
            </defs>
        </svg>
        <!-- Variant 1: Avatar inside gradient (default/current) -->
        <template v-if="variant === 1">
            <div class="flex gap-5 rounded-[10px] p-2.5" :style="{ background: colorGradient }">
                <!-- Avatar -->
                <div class="flex shrink-0 items-center justify-center overflow-hidden rounded-full">
                    <Avatar
                        :src="userData?.avatar_path ?? undefined"
                        :alt="userData?.full_name ?? 'User'"
                        :text="getInitials(userData?.full_name)"
                        class="size-[100px] rounded-full"
                    />
                </div>

                <!-- Header Content -->
                <div class="flex flex-1 flex-col justify-center py-1.5">
                    <!-- Username -->
                    <div class="mb-0.5 flex items-center justify-between">
                        <p class="w-[198px] text-base font-medium text-white">
                            {{ userData?.display_name ?? 'username' }}
                        </p>
                    </div>

                    <!-- Stats -->
                    <div class="flex items-center">
                        <!-- Use deferred global counts when useGlobalCounts is true -->
                        <Deferred v-if="useGlobalCounts" data="userCounts">
                            <template #fallback>
                                <CountsSkeleton />
                            </template>
                            <div class="flex w-full items-start gap-4">
                                <div class="flex flex-col items-start">
                                    <p class="text-base font-normal text-white">{{ globalCounts?.events_count ?? 0 }}</p>
                                    <p class="text-sm font-normal text-white">Events</p>
                                </div>
                                <div class="flex flex-col items-start">
                                    <p class="text-base font-normal text-white">{{ globalCounts?.connections_count ?? 0 }}</p>
                                    <p class="text-sm font-normal text-white">Connections</p>
                                </div>
                            </div>
                        </Deferred>
                        <!-- Use passed userData counts (default behavior) -->
                        <div v-else class="flex w-full items-start gap-4">
                            <div class="flex flex-col items-start">
                                <p class="text-base font-normal text-white">{{ userData?.events_count ?? 0 }}</p>
                                <p class="text-sm font-normal text-white">Events</p>
                            </div>
                            <div class="flex flex-col items-start">
                                <p class="text-base font-normal text-white">{{ userData?.connections_count ?? 0 }}</p>
                                <p class="text-sm font-normal text-white">Connections</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- Variant 2: Avatar in separate box -->
        <template v-else>
            <div class="flex gap-2.5">
                <!-- Avatar fills entire box with rounded corners -->
                <Avatar
                    :src="userData?.avatar_path ?? undefined"
                    :alt="userData?.full_name ?? 'User'"
                    :text="getInitials(userData?.full_name)"
                    class="size-[110px] shrink-0 rounded-[10px]"
                />

                <!-- Gradient Header Section -->
                <div class="flex flex-1 flex-col justify-center rounded-[10px] px-4 py-2.5" :style="{ background: colorGradient }">
                    <!-- Username -->
                    <div class="mb-0.5">
                        <p class="text-base font-medium text-white">
                            {{ userData?.display_name ?? 'username' }}
                        </p>
                    </div>

                    <!-- Stats -->
                    <!-- Use deferred global counts when useGlobalCounts is true -->
                    <Deferred v-if="useGlobalCounts" data="userCounts">
                        <template #fallback>
                            <CountsSkeleton />
                        </template>
                        <div class="flex items-start gap-4">
                            <div class="flex flex-col items-start">
                                <p class="text-base font-normal text-white">{{ globalCounts?.events_count ?? 0 }}</p>
                                <p class="text-sm font-normal text-white">Events</p>
                            </div>
                            <div class="flex flex-col items-start">
                                <p class="text-base font-normal text-white">{{ globalCounts?.connections_count ?? 0 }}</p>
                                <p class="text-sm font-normal text-white">Connections</p>
                            </div>
                        </div>
                    </Deferred>
                    <!-- Use passed userData counts (default behavior) -->
                    <div v-else class="flex items-start gap-4">
                        <div class="flex flex-col items-start">
                            <p class="text-base font-normal text-white">{{ userData?.events_count ?? 0 }}</p>
                            <p class="text-sm font-normal text-white">Events</p>
                        </div>
                        <div class="flex flex-col items-start">
                            <p class="text-base font-normal text-white">{{ userData?.connections_count ?? 0 }}</p>
                            <p class="text-sm font-normal text-white">Connections</p>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <div class="flex flex-col gap-5">
            <!-- Name and Position -->
            <div class="flex flex-col">
                <h3 class="mb-0.5 text-xl font-medium text-[#0D0B2B]">
                    {{ userData?.full_name ?? 'Your Full Name' }}
                </h3>
                <p class="mb-2 text-sm font-normal text-[#0D0B2B]">
                    <template v-if="userData?.job_title">{{ userData.job_title }}</template>
                    <template v-else>Your Job Title</template>
                    <template v-if="userData?.organization"> | {{ userData.organization }}</template>
                </p>

                <!-- Social Icons -->
                <div v-if="displayContactLinks.length > 0" class="flex items-center gap-2.5">
                    <template v-for="link in displayContactLinks" :key="link.platform">
                        <a
                            v-if="platformIconMap[link.platform]"
                            :href="formatUrl(link.platform, link.url)"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="social-icon-gradient h-7 w-7 shrink-0 transition-opacity hover:opacity-80"
                            :aria-label="link.platform"
                        >
                            <Icon :icon="platformIconMap[link.platform]" class="h-full w-full" />
                        </a>
                    </template>
                </div>
            </div>

            <!-- Location -->
            <p class="font-['Rubik'] text-sm font-normal text-[#0D0B2B]">Based in {{ userData?.based_location ?? 'Your Location' }}</p>
        </div>
    </div>
</template>

<style scoped>
.social-icon-gradient {
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.social-icon-gradient :deep(svg) {
    width: 100%;
    height: 100%;
}
</style>

<!-- Unscoped style needed for SVG gradient fill URL reference to work -->
<style>
.social-icon-gradient svg path {
    fill: url(#social-icon-gradient) !important;
}
</style>
