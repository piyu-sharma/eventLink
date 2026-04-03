<script setup lang="ts">
import Avatar from '@/components/ui/Avatar.vue';
import { getInitials } from '@/composables/useInitials';
import type { User } from '@/types';
import { Link } from '@inertiajs/vue3';

interface Props {
    logoUrl: string;
    user?: User;
}

defineProps<Props>();
</script>

<template>
    <div class="flex h-[80px] w-full items-center justify-between bg-[#291D7B] px-4 sm:px-8 md:px-12 lg:h-[140px] lg:px-40">
        <div>
            <Link href="/events/bizseed">
                <img :src="logoUrl" class="h-[40px] sm:h-[50px] lg:h-auto cursor-pointer" alt="BizSeed Logo" />
            </Link>
        </div>
        <div class="flex items-center gap-2 sm:gap-3">
            <!-- Show Register button if not authenticated -->
            <UButton
                v-if="!user"
                :ui="{ base: `rounded-2.5a text-black bg-[#D3A8F1] text-sm sm:text-base` }"
                :href="'/register?intended=/events/bizseed/event_register'"
            >
                Register
            </UButton>

            <!-- Show Avatar if authenticated -->
            <Link v-if="user" href="/dashboard">
                <Avatar
                    :src="user.avatar_path || undefined"
                    :alt="user.full_name"
                    :text="getInitials(user.full_name)"
                    size="xl"
                    class="cursor-pointer lg:size-[80px]"
                />
            </Link>
        </div>
    </div>
</template>
