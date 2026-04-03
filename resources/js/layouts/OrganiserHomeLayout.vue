<script setup lang="ts">
import OrganizationController from '@/actions/App/Http/Controllers/OrganizationController';
import Avatar from '@/components/ui/Avatar.vue';
import { getInitials } from '@/composables/useInitials';
import { logout } from '@/routes';
import { Icon } from '@iconify/vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

interface Props {
    organization?: {
        id?: number;
        name?: string;
        slug: string;
    };
}

const props = defineProps<Props>();

const page = usePage();
const user = computed(() => (page.props.auth as { user: any } | undefined)?.user);

const profileMenuItems = [
    {
        label: 'Log out',
        icon: 'heroicons:arrow-right-on-rectangle-20-solid',
        onSelect: () => router.post(logout.url()),
    },
];

// Compute tab URLs from the organization prop using Wayfinder
const manageUrl = computed(() =>
    props.organization ? OrganizationController.manage.url(props.organization) : null,
);
const eventsUrl = computed(() =>
    props.organization ? OrganizationController.events.url(props.organization) : null,
);

// Determine active tab based on current URL
const activeTab = computed(() => {
    if (!props.organization) return null;
    const url = page.url;
    if (url.includes('/events')) {
        return 'events';
    }
    return 'organization';
});
</script>

<template>
    <div class="min-h-screen">
        <!-- Navigation Bar -->
        <nav
            class="flex items-center justify-between px-4 sm:px-8 md:px-12 lg:px-[80px] py-[15px]"
            style="background: linear-gradient(177deg, #4b2976 14%, #b53a70 84%); box-shadow: 0px 5px 25px 0px rgba(0, 0, 0, 0.3)"
        >
            <!-- Left: Logo -->
            <Link href="/" prefetch class="flex items-center gap-[5px]">
                <img src="/storage/logos/eventlink-logo.svg" alt="EventLink" class="h-[20px]" />
            </Link>

            <!-- Center: Navigation Tabs (only when inside an organization) -->
            <div v-if="organization && manageUrl && eventsUrl" class="flex items-center gap-[10px]">
                <!-- Organization Tab -->
                <Link
                    :href="manageUrl"
                    prefetch
                    :class="[
                        'flex items-center justify-center rounded-[10px] px-[10px] py-[5px] text-[18px] text-white transition-all',
                        activeTab === 'organization'
                            ? 'border border-[#d9d9d9] bg-[rgba(239,246,255,0.2)] font-medium'
                            : 'bg-[rgba(239,246,255,0.2)] font-normal hover:bg-[rgba(239,246,255,0.3)]',
                    ]"
                >
                    Organization
                </Link>

                <!-- Events Tab -->
                <Link
                    :href="eventsUrl"
                    prefetch
                    :class="[
                        'flex items-center justify-center rounded-[10px] px-[10px] py-[5px] text-[18px] text-white transition-all',
                        activeTab === 'events'
                            ? 'border border-[#d9d9d9] bg-[rgba(239,246,255,0.2)] font-medium'
                            : 'bg-[rgba(239,246,255,0.2)] font-normal hover:bg-[rgba(239,246,255,0.3)]',
                    ]"
                >
                    Events
                </Link>
            </div>

            <!-- Right: Actions -->
            <div class="flex items-center gap-[15px]">
                <!-- Chat & Notifications -->
                <div class="flex items-center gap-[5px]">
                    <!-- Chat Button -->
                    <button
                        class="flex h-[25px] w-[25px] items-center justify-center rounded-[18px]"
                        style="box-shadow: 0px 5px 20px 0px rgba(0, 0, 0, 0.1)"
                    >
                        <Icon icon="mdi:chat-outline" class="h-[20px] w-[20px] text-white" />
                    </button>

                    <!-- Notifications Button -->
                    <button
                        class="flex h-[28px] w-[28px] items-center justify-center rounded-[18px]"
                        style="box-shadow: 0px 5px 20px 0px rgba(0, 0, 0, 0.1)"
                    >
                        <Icon icon="mdi:bell-outline" class="h-[20px] w-[20px] text-white" />
                    </button>
                </div>

                <!-- User Avatar with Dropdown -->
                <UDropdownMenu v-if="user" :items="profileMenuItems">
                    <button class="flex cursor-pointer items-center">
                        <Avatar
                            :src="user.avatar_path || undefined"
                            :alt="user.display_name || user.full_name || user.name"
                            :text="getInitials(user.display_name || user.full_name || user.name)"
                            size="lg"
                        />
                    </button>
                </UDropdownMenu>
            </div>
        </nav>

        <!-- Main Content Area -->
        <main class="bg-white px-4 sm:px-8 md:px-12 lg:px-[80px] py-6 sm:py-8 md:py-[40px]">
            <slot />
        </main>
    </div>
</template>
