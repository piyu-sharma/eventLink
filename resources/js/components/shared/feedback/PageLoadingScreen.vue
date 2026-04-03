<script setup lang="ts">
import { usePageLoading } from '@/composables/usePageLoading';

const { isLoading } = usePageLoading();
</script>

<template>
    <Teleport to="body">
        <Transition name="loading-fade">
            <div
                v-if="isLoading"
                class="fixed inset-0 z-[9999] flex flex-col items-center justify-center bg-eventlink"
                role="status"
                aria-label="Loading page"
            >
                <!-- Background pattern -->
                <img
                    src="/storage/backgrounds/eventlink-bg-icon.svg"
                    alt=""
                    aria-hidden="true"
                    class="absolute inset-0 h-full w-full scale-110 object-cover"
                />

                <!-- Logo with bounce animation -->
                <div class="relative z-10 flex flex-col items-center">
                    <img
                        src="/storage/logos/eventlink-logo.svg"
                        alt="EventLink"
                        class="h-8 animate-logo-bounce"
                    />
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
/* Fade transition */
.loading-fade-enter-active {
    transition: opacity 300ms ease-out;
}

.loading-fade-leave-active {
    transition: opacity 200ms ease-in;
}

.loading-fade-enter-from,
.loading-fade-leave-to {
    opacity: 0;
}

/* Logo bounce animation */
@keyframes logo-bounce {
    0%,
    100% {
        transform: translateY(0) scale(1);
    }
    50% {
        transform: translateY(-10px) scale(1.03);
    }
}

.animate-logo-bounce {
    animation: logo-bounce 2s ease-in-out infinite;
}

</style>
