<script setup lang="ts">
import OrganizationController from '@/actions/App/Http/Controllers/OrganizationController';
import ContactCard from '@/components/shared/display/ContactCard.vue';
import { Icon } from '@iconify/vue';
import { computed, ref, watch, onMounted, onUnmounted } from 'vue';

interface Role {
    name: string;
    requires_verification: boolean;
}

interface ContactLink {
    platform: string;
    url: string;
}

interface MemberProfile {
    full_name: string;
    display_name: string;
    avatar_path: string | null;
    job_title: string | null;
    organization: string | null;
    based_location: string | null;
    events_count: number;
    connections_count: number;
    roles: Role[];
    contact_links: ContactLink[];
    card_variant: number;
    card_color: string | null;
}

interface Props {
    open: boolean;
    userId: string | null;
    organizationSlug: string;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const isLoading = ref(false);
const profile = ref<MemberProfile | null>(null);
const error = ref<string | null>(null);

const isOpen = computed({
    get: () => props.open,
    set: (value) => emit('update:open', value),
});

const close = () => {
    isOpen.value = false;
};

const handleBackdropClick = (event: MouseEvent) => {
    if (event.target === event.currentTarget) {
        close();
    }
};

const handleKeydown = (event: KeyboardEvent) => {
    if (event.key === 'Escape' && isOpen.value) {
        close();
    }
};

const fetchProfile = async () => {
    if (!props.userId || !props.organizationSlug) return;

    isLoading.value = true;
    error.value = null;
    profile.value = null;

    try {
        const response = await fetch(OrganizationController.getMemberProfile.url({ organization: props.organizationSlug, user: props.userId }));
        if (!response.ok) {
            throw new Error('Failed to load profile');
        }
        profile.value = await response.json();
    } catch (e) {
        error.value = 'Failed to load profile. Please try again.';
    } finally {
        isLoading.value = false;
    }
};

// Fetch profile when modal opens with a new user
watch(
    () => [props.open, props.userId] as const,
    ([newOpen, newUserId], oldValues) => {
        const [oldOpen, oldUserId] = oldValues ?? [false, null];
        if (newOpen && newUserId && (newUserId !== oldUserId || !oldOpen)) {
            fetchProfile();
        }
        if (!newOpen) {
            profile.value = null;
            error.value = null;
        }
    },
    { immediate: true }
);

// Handle escape key
onMounted(() => {
    document.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
    document.removeEventListener('keydown', handleKeydown);
});

// Computed props for ContactCard
const userData = computed(() => {
    if (!profile.value) return undefined;
    return {
        full_name: profile.value.full_name,
        avatar_path: profile.value.avatar_path,
        display_name: profile.value.display_name,
        job_title: profile.value.job_title ?? undefined,
        organization: profile.value.organization ?? undefined,
        based_location: profile.value.based_location ?? undefined,
        roles: profile.value.roles,
        events_count: profile.value.events_count,
        connections_count: profile.value.connections_count,
    };
});

const contactLinks = computed(() => profile.value?.contact_links ?? []);

const colorGradient = computed(() => {
    if (profile.value?.card_color) {
        return profile.value.card_color;
    }
    return 'linear-gradient(90deg, #4B2976 18%, #B53A70 100%)';
});

const variant = computed(() => profile.value?.card_variant ?? 1);
</script>

<template>
    <Teleport to="body">
        <Transition name="fade">
            <div
                v-if="isOpen"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
                @click="handleBackdropClick"
            >
                <div class="w-full max-w-[400px]">
                    <!-- Loading State -->
                    <div
                        v-if="isLoading"
                        class="flex w-full flex-col gap-5 rounded-[20px] bg-white p-5 shadow-[0_5px_25px_0_rgba(0,0,0,0.15)]"
                    >
                        <!-- Skeleton Header -->
                        <div class="flex gap-5 rounded-[10px] bg-eventlink p-2.5">
                            <div class="h-[100px] w-[100px] animate-pulse rounded-full bg-white/30"></div>
                            <div class="flex flex-1 flex-col justify-center gap-2 py-1.5">
                                <div class="h-5 w-32 animate-pulse rounded bg-white/30"></div>
                                <div class="flex gap-4">
                                    <div class="flex flex-col gap-1">
                                        <div class="h-4 w-8 animate-pulse rounded bg-white/30"></div>
                                        <div class="h-3 w-12 animate-pulse rounded bg-white/30"></div>
                                    </div>
                                    <div class="flex flex-col gap-1">
                                        <div class="h-4 w-8 animate-pulse rounded bg-white/30"></div>
                                        <div class="h-3 w-16 animate-pulse rounded bg-white/30"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Skeleton Body -->
                        <div class="flex flex-col gap-5">
                            <div class="flex flex-col gap-2">
                                <div class="h-6 w-40 animate-pulse rounded bg-gray-200"></div>
                                <div class="h-4 w-56 animate-pulse rounded bg-gray-200"></div>
                                <div class="mt-2 flex gap-2">
                                    <div class="h-7 w-7 animate-pulse rounded bg-gray-200"></div>
                                    <div class="h-7 w-7 animate-pulse rounded bg-gray-200"></div>
                                    <div class="h-7 w-7 animate-pulse rounded bg-gray-200"></div>
                                </div>
                            </div>
                            <div class="h-4 w-32 animate-pulse rounded bg-gray-200"></div>
                        </div>
                    </div>

                    <!-- Error State -->
                    <div
                        v-else-if="error"
                        class="flex w-full flex-col items-center gap-4 rounded-[20px] bg-white p-8 shadow-[0_5px_25px_0_rgba(0,0,0,0.15)]"
                    >
                        <Icon icon="mdi:alert-circle-outline" class="h-12 w-12 text-red-500" />
                        <p class="text-center text-gray-600">{{ error }}</p>
                        <button
                            type="button"
                            class="rounded-lg bg-primary px-4 py-2 text-white transition-opacity hover:opacity-80"
                            @click="fetchProfile"
                        >
                            Try Again
                        </button>
                    </div>

                    <!-- Contact Card -->
                    <ContactCard
                        v-else-if="profile"
                        :user-data="userData"
                        :contact-links="contactLinks"
                        :color-gradient="colorGradient"
                        :variant="variant"
                    />
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.2s ease;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>
