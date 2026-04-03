<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Icon } from '@iconify/vue';

interface Props {
    titleHighlight: string;
    primaryAction: string;
    secondaryAction: string;
    secondaryActionHref: string;
    showTerms?: boolean;
}

withDefaults(defineProps<Props>(), {
    showTerms: false,
});

const isLoading = ref(false);
const loadingProvider = ref<string | null>(null);

function handleAuthClick(provider: string) {
    isLoading.value = true;
    loadingProvider.value = provider;
}
</script>

<template>
    <div class="z-10 flex min-h-[440px] w-full max-w-[314px] flex-col gap-6 rounded-[20px] bg-white p-5 md:-ml-10">
        <div class="flex flex-col gap-2.5">
            <p class="text-[24px] font-semibold text-black">
                EventLink for <span class="text-gradient-eventlink">{{ titleHighlight }}</span>
            </p>
            <p class="text-[16px] text-black">
                {{ primaryAction }}
                <Link :href="secondaryActionHref">
                    <span class="cursor-pointer underline transition-all hover:text-primary">{{ secondaryAction }}</span>
                </Link>
            </p>
        </div>
        <div class="flex flex-col gap-2.5">
            <a
                href="/auth/linkedin"
                class="flex cursor-pointer flex-row items-center gap-2.5 rounded-[10px] bg-[#0A66C2] p-2.5 transition-colors hover:bg-[#094d91] disabled:cursor-not-allowed disabled:opacity-50"
                :class="{ 'pointer-events-none opacity-50': isLoading }"
                @click="handleAuthClick('linkedin')"
            >
                <Icon v-if="loadingProvider === 'linkedin'" icon="mdi:loading" class="h-[24px] w-[24px] animate-spin text-white" />
                <img v-else class="h-[24px] w-[24px]" src="/storage/icons/social/linkedin.svg" alt="LinkedIn" />
                <span class="text-white">{{ loadingProvider === 'linkedin' ? 'Connecting...' : 'Continue with LinkedIn' }}</span>
            </a>
            <div class="flex flex-row items-center gap-2 py-2">
                <div class="h-[1px] flex-1 bg-[#D9D9D9]" />
                <span class="text-sm text-[#D9D9D9]">or</span>
                <div class="h-[1px] flex-1 bg-[#D9D9D9]" />
            </div>
            <a
                href="/auth/google"
                class="flex cursor-pointer flex-row items-center gap-2.5 rounded-[10px] bg-white p-2.5 drop-shadow-lg transition-colors hover:bg-gray-50"
                :class="{ 'pointer-events-none opacity-50': isLoading }"
                @click="handleAuthClick('google')"
            >
                <Icon v-if="loadingProvider === 'google'" icon="mdi:loading" class="h-[24px] w-[24px] animate-spin text-black" />
                <img v-else class="h-[24px] w-[24px]" src="/storage/icons/social/google.svg" alt="Google" />
                <span class="text-black">{{ loadingProvider === 'google' ? 'Connecting...' : 'Continue with Google' }}</span>
            </a>
            <div class="flex flex-row items-center justify-center gap-3 pt-2">
                <a
                    href="/auth/microsoft"
                    class="flex h-[44px] w-[44px] cursor-pointer items-center justify-center rounded-[10px] bg-[#2F2F2F] transition-colors hover:bg-[#1a1a1a]"
                    :class="{ 'pointer-events-none opacity-50': isLoading }"
                    title="Continue with Microsoft"
                    aria-label="Continue with Microsoft"
                    @click="handleAuthClick('microsoft')"
                >
                    <Icon v-if="loadingProvider === 'microsoft'" icon="mdi:loading" class="h-[24px] w-[24px] animate-spin text-white" />
                    <img v-else class="h-[24px] w-[24px]" src="/storage/icons/social/microsoft.svg" alt="Microsoft" />
                </a>
                <a
                    href="/auth/facebook"
                    class="flex h-[44px] w-[44px] cursor-pointer items-center justify-center rounded-[10px] bg-[#1877F2] transition-colors hover:bg-[#1266d4]"
                    :class="{ 'pointer-events-none opacity-50': isLoading }"
                    title="Continue with Facebook"
                    aria-label="Continue with Facebook"
                    @click="handleAuthClick('facebook')"
                >
                    <Icon v-if="loadingProvider === 'facebook'" icon="mdi:loading" class="h-[24px] w-[24px] animate-spin text-white" />
                    <img v-else class="h-[24px] w-[24px]" src="/storage/icons/social/facebook.svg" alt="Facebook" />
                </a>
                <a
                    href="/auth/line"
                    class="flex h-[44px] w-[44px] cursor-pointer items-center justify-center rounded-[10px] bg-[#00B900] transition-colors hover:bg-[#009a00]"
                    :class="{ 'pointer-events-none opacity-50': isLoading }"
                    title="Continue with LINE"
                    aria-label="Continue with LINE"
                    @click="handleAuthClick('line')"
                >
                    <Icon v-if="loadingProvider === 'line'" icon="mdi:loading" class="h-[24px] w-[24px] animate-spin text-white" />
                    <img v-else class="h-[24px] w-[24px]" src="/storage/icons/social/line.svg" alt="LINE" />
                </a>
            </div>
        </div>
        <div v-if="showTerms">
            <span class="text-[14px] text-black">
                By continuing, you agree to EventLink's
                <Link href="/termsandconditions" class="text-black underline transition-all hover:text-primary">Terms and Conditions</Link>
                and
                <Link href="/privacypolicy" class="text-black underline transition-all hover:text-primary">Privacy Policy</Link>.
            </span>
        </div>
    </div>
</template>
