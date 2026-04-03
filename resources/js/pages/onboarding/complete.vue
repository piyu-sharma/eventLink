<script setup lang="ts">
import CelebrationStars from '@/components/shared/display/CelebrationStars.vue';
import ContactCard from '@/components/shared/display/ContactCard.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Icon } from '@iconify/vue';
import { useForm } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';

interface Role {
    name: string;
    requires_verification: boolean;
}

interface ContactLink {
    platform: string;
    url: string;
}

interface Props {
    userData?: {
        full_name?: string;
        nick_name?: string;
        display_name?: string;
        job_title?: string;
        organization?: string;
        based_location?: string;
        avatar_path?: string | null;
        roles?: Role[];
        card_variant?: number;
        card_color?: string;
        events_count?: number;
        connections_count?: number;
        contactLinks?: ContactLink[];
    };
}

const props = defineProps<Props>();

const form = useForm({});

const countdown = ref(5);
let intervalId: ReturnType<typeof setInterval> | null = null;

const colorGradient = computed(() => {
    const color = props.userData?.card_color ?? '#4B2976';
    // Create a gradient based on the selected color
    const gradients: Record<string, string> = {
        '#4B2976': 'linear-gradient(150deg, #4B2976 14%, #B53A70 84%)',
        '#1E40AF': 'linear-gradient(150deg, #1E40AF 14%, #3B82F6 84%)',
        '#047857': 'linear-gradient(150deg, #047857 14%, #10B981 84%)',
        '#EA580C': 'linear-gradient(150deg, #EA580C 14%, #F97316 84%)',
        '#DB2777': 'linear-gradient(150deg, #DB2777 14%, #EC4899 84%)',
    };
    return gradients[color] ?? gradients['#4B2976'];
});

const handleGoToDashboard = () => {
    if (intervalId) clearInterval(intervalId);
    form.post('/onboarding/complete', {
        preserveScroll: true,
    });
};

onMounted(() => {
    intervalId = setInterval(() => {
        countdown.value--;
        if (countdown.value <= 0) {
            handleGoToDashboard();
        }
    }, 1000);
});

onUnmounted(() => {
    if (intervalId) clearInterval(intervalId);
});
</script>

<template>
    <AuthLayout>
        <Transition
            appear
            enter-active-class="transition ease-out duration-300"
            enter-from-class="opacity-0 scale-[0.98]"
            enter-to-class="opacity-100 scale-100"
        >
            <div class="flex flex-col items-center justify-center gap-5 py-8">
            <!-- Celebration Header -->
            <div class="flex flex-col items-center gap-[5px]">
                <CelebrationStars />
                <p class="text-lg font-normal text-white text-center">Congratulations on your Profile!</p>
            </div>

            <!-- Profile Card Preview -->
            <ContactCard
                :user-data="{
                    full_name: userData?.full_name,
                    display_name: userData?.display_name ?? '',
                    avatar_path: userData?.avatar_path,
                    job_title: userData?.job_title,
                    organization: userData?.organization,
                    based_location: userData?.based_location,
                    roles: userData?.roles,
                    events_count: userData?.events_count ?? 0,
                    connections_count: userData?.connections_count ?? 0,
                }"
                :contact-links="userData?.contactLinks"
                :color-gradient="colorGradient"
                :variant="userData?.card_variant ?? 1"
            />

            <!-- App Download Banner -->
            <div class="flex items-center gap-[10px] px-5 py-[15px] rounded-[10px] bg-white/20 backdrop-blur-sm border-2 border-white/10 w-[341px]">
                <Icon icon="material-symbols:file-download" class="text-white shrink-0" width="38" height="38" />
                <p class="flex-1 text-sm font-normal text-white">
                    Download EventLink's App for a better event experience.
                </p>
            </div>

            <!-- Auto-redirect Countdown -->
            <div class="flex flex-col items-center gap-2 text-white text-sm">
                <p>You will be redirected in {{ countdown }} seconds.</p>
                <button
                    @click="handleGoToDashboard"
                    class="underline hover:text-accent transition-colors"
                    :disabled="form.processing"
                >
                    Click here if you haven't been redirected
                </button>
            </div>
        </div>
        </Transition>
    </AuthLayout>
</template>
