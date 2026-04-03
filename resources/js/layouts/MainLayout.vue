<script setup lang="ts">
import GradientBackground from '@/components/GradientBackground.vue';
import LandingNavbar from '@/components/LandingNavbar.vue';

interface Props {
    withGradient?: boolean;
}

withDefaults(defineProps<Props>(), {
    withGradient: true,
});
</script>

<template>
    <div class="relative flex min-h-screen flex-col">
        <GradientBackground v-if="withGradient" />

        <LandingNavbar />

        <div class="relative mt-26 px-4 py-6 md:px-[60px] lg:px-[100px] xl:px-[150px]">
            <slot />
        </div>
    </div>
</template>
