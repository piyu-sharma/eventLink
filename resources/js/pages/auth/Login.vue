<script setup lang="ts">
import AuthProviderCard from '@/components/shared/AuthProviderCard.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <AuthLayout>
        <Head title="Log in" />
        <div class="page-enter flex flex-col items-center gap-4 px-4 md:gap-6 md:px-0">
            <h1 class="text-center text-3xl font-bold text-white sm:text-5xl md:text-6xl lg:text-[88px]">Faster. Easier. Free.</h1>
            <div class="flex w-full max-w-6xl flex-col items-center justify-center md:flex-row">
                <img
                    id="banner"
                    src="/storage/stock/organisers-stock.png"
                    alt="EventLink Hero Image"
                    class="z-0 my-4 hidden rounded-l-[20px] md:block"
                />
                <AuthProviderCard
                    title-highlight="Everyone"
                    primary-action="Sign In or"
                    secondary-action="Create Account"
                    secondary-action-href="/register"
                />
            </div>
        </div>
    </AuthLayout>
</template>

<style scoped>
.page-enter {
    animation: fadeSlideUp 1s cubic-bezier(0.16, 1, 0.3, 1);
}

@keyframes fadeSlideUp {
    from {
        opacity: 0;
        transform: translateY(12px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>
