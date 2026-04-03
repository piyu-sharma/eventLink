<script setup lang="ts">
import { Icon } from '@iconify/vue';

// Static demo data matching Figma design
const userData = {
    name: 'Airada Songpattanayuth',
    organization: 'BAScii Chulalongkorn University',
    avatarUrl: '/storage/defaults/user-avatar.png',
    daysUntilEvent: 28,
};
</script>

<template>
    <header class="flex items-center justify-between bg-sidebar px-10 py-3">
        <!-- Left: User Info -->
        <div class="flex items-center gap-3.5">
            <img
                :src="userData.avatarUrl"
                :alt="userData.name"
                class="h-[54px] w-[54px] rounded-full object-cover"
            />
            <p class="text-lg text-white">
                {{ userData.name }} | <span class="font-medium">{{ userData.organization }}</span>
            </p>
        </div>

        <!-- Right: Countdown + Actions -->
        <div class="flex items-center gap-5">
            <p class="text-lg text-white">
                {{ userData.daysUntilEvent }} days<span> until event starts</span>
            </p>
            <div class="flex items-center gap-2.5">
                <!-- Chat Button (future: opens messaging panel) -->
                <button
                    class="flex h-[45px] w-[45px] items-center justify-center rounded-[18px] bg-white/10 transition-colors hover:bg-white/20"
                >
                    <Icon icon="mdi:chat-outline" class="h-6 w-6 text-white" />
                </button>
                <!-- Notifications Button (future: opens notification drawer) -->
                <button
                    class="flex h-[45px] w-[45px] items-center justify-center rounded-[18px] bg-white/10 transition-colors hover:bg-white/20"
                >
                    <Icon icon="mdi:bell-outline" class="h-6 w-6 text-white" />
                </button>
            </div>
        </div>
    </header>
</template>
