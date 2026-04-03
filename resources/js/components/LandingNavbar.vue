<template>
    <div class="fixed top-0 z-50 w-full px-4 pt-3 md:px-[60px] md:pt-8 lg:px-[100px] xl:px-[150px]">
        <nav
            class="relative z-10 flex h-[58px] w-full items-center justify-between rounded-full bg-[#EFF6FF]/20 px-6 shadow-lg backdrop-blur-md md:h-[62px] md:px-24"
        >
            <!-- Mobile layout -->
            <div class="flex w-full items-center justify-between md:hidden">
                <!-- Mobile menu button (left) -->
                <button @click="toggleMobileMenu" class="text-white focus:outline-none">
                    <svg v-if="!isMobileMenuOpen" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <svg v-else class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                <!-- Logo (center) -->
                <a href="/" class="absolute left-1/2 -translate-x-1/2 transform">
                    <img src="/storage/logos/eventlink-logo.svg" alt="EventLink Logo" class="h-3" />
                </a>
            </div>

            <!-- Desktop layout -->
            <a href="/" class="hidden md:block">
                <img src="/storage/logos/eventlink-logo.svg" alt="EventLink Logo" class="h-auto" />
            </a>

            <!-- Desktop menu -->
            <div class="hidden items-center gap-10 md:flex">
                <div class="relative" v-for="item in links" :key="item.label">
                    <div v-if="item.link" class="text-[14px] font-normal text-white hover:text-gray-300">
                        <a :href="item.link">
                            {{ item.label }}
                        </a>
                    </div>
                    <!-- Dropdown -->
                    <div v-else>
                        <button
                            @click="toggleDropdown(item.label)"
                            class="flex cursor-pointer items-center gap-5 text-white hover:text-gray-300 focus:outline-none"
                        >
                            <span class="text-[14px] font-normal">{{ item.label }}</span>
                            <ChevronDown class="h-6 w-6 transition-transform duration-200" :class="{ 'rotate-180': openDropdown === item.label }" />
                        </button>
                        <div
                            v-if="openDropdown === item.label"
                            class="absolute top-8 -left-8 mt-2 w-40 rounded-lg border border-purple-600/20 bg-gradient-to-r from-purple-900/95 to-purple-800/95 py-2 shadow-lg backdrop-blur-md"
                        >
                            <a
                                v-for="option in item.options"
                                :key="option.label"
                                :href="option.link"
                                class="block px-4 py-2 text-white transition-colors hover:bg-white/10"
                            >
                                {{ option.label }}
                            </a>
                        </div>
                    </div>
                </div>
                <a v-if="user" href="/settings/profile" class="flex items-center">
                    <Avatar
                        :src="user.avatar_path || undefined"
                        :alt="user.display_name || user.full_name"
                        :text="getInitials(user.display_name || user.full_name)"
                        size="md"
                        class="cursor-pointer transition-opacity hover:opacity-80"
                    />
                </a>
                <Button v-else variant="primary" class="bg-eventlink font-medium" @click="goToSignup"> Sign Up </Button>
            </div>
        </nav>

        <!-- Mobile menu dropdown -->
        <div v-if="isMobileMenuOpen" class="mx-4 mt-2 rounded-2xl bg-white/10 shadow-lg backdrop-blur-md md:hidden">
            <div class="flex flex-col px-6 py-4">
                <div v-for="item in links" :key="item.label" class="py-2">
                    <div v-if="item.link">
                        <a :href="item.link" @click="isMobileMenuOpen = false" class="text-[14px] font-normal text-white hover:text-gray-300">
                            {{ item.label }}
                        </a>
                    </div>
                    <div v-else>
                        <button
                            @click="toggleDropdown(item.label)"
                            class="flex w-full items-center gap-2 text-white hover:text-gray-300 focus:outline-none"
                        >
                            <span class="text-[14px] font-normal">{{ item.label }}</span>
                            <ChevronDown class="h-4 w-4 transition-transform duration-200" :class="{ 'rotate-180': openDropdown === item.label }" />
                        </button>
                        <div v-if="openDropdown === item.label" class="mt-2 ml-4">
                            <a
                                v-for="option in item.options"
                                :key="option.label"
                                :href="option.link"
                                @click="isMobileMenuOpen = false"
                                class="block py-1 text-[14px] text-white hover:text-gray-300"
                            >
                                {{ option.label }}
                            </a>
                        </div>
                    </div>
                </div>
                <div class="border-t border-gray-700 pt-4">
                    <a v-if="user" href="/settings/profile" class="flex items-center justify-center" @click="isMobileMenuOpen = false">
                        <Avatar
                            :src="user.avatar_path || undefined"
                            :alt="user.display_name || user.full_name"
                            :text="getInitials(user.display_name || user.full_name)"
                            size="md"
                            class="cursor-pointer transition-opacity hover:opacity-80"
                        />
                    </a>
                    <Button v-else variant="primary" class="w-full bg-eventlink" @click="goToSignup"> Sign Up </Button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import Avatar from '@/components/ui/Avatar.vue';
import Button from '@/components/ui/Button.vue';
import { getInitials } from '@/composables/useInitials';
import { usePage } from '@inertiajs/vue3';
import { ChevronDown } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

type NavLink = {
    label: string;
    link?: string;
    options?: { label: string; link: string }[];
};

const links: NavLink[] = [{ label: 'Blog', link: 'https://www.eventlink.dev/blog' }];

const page = usePage();
const user = computed(() => (page.props.auth as { user: any } | undefined)?.user);

const openDropdown = ref<string | null>(null);
const isMobileMenuOpen = ref(false);

function toggleDropdown(label: string) {
    openDropdown.value = openDropdown.value === label ? null : label;
}

function toggleMobileMenu() {
    isMobileMenuOpen.value = !isMobileMenuOpen.value;
}

function handleClickOutside(event: MouseEvent) {
    const nav = document.querySelector('nav');
    if (nav && !nav.contains(event.target as Node)) {
        openDropdown.value = null;
        isMobileMenuOpen.value = false;
    }
}

onMounted(() => {
    document.addEventListener('mousedown', handleClickOutside);
});

onBeforeUnmount(() => {
    document.removeEventListener('mousedown', handleClickOutside);
});

const goToSignup = () => {
    window.open('https://organiser.linkmyexpo.com', '_blank');
    isMobileMenuOpen.value = false;
};
</script>
