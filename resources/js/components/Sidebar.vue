<script setup lang="ts">
import AgendaFlowIcon from '@/components/icons/AgendaFlowIcon.vue';
import EventIQIcon from '@/components/icons/EventIQIcon.vue';
import InsightXIcon from '@/components/icons/InsightXIcon.vue';
import WebCoreIcon from '@/components/icons/WebCoreIcon.vue';
import { Icon } from '@iconify/vue';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { ref, type Component } from 'vue';

// ============================================
// State
// ============================================
const isCollapsed = ref(true);
const activeItem = ref<string>('EventIQ');

// ============================================
// Mock Data
// ============================================
const mockEvent = {
    name: 'Tech Conference 2025',
    date: 'Mar 15, 2025',
};

interface NavItem {
    id: string;
    title: string;
    icon: Component;
}

const navItems: NavItem[] = [
    { id: 'EventIQ', title: 'EventIQ', icon: EventIQIcon },
    { id: 'AgendaFlow', title: 'AgendaFlow', icon: AgendaFlowIcon },
    { id: 'WebCore', title: 'WebCore', icon: WebCoreIcon },
    { id: 'InsightX', title: 'InsightX', icon: InsightXIcon },
];

// ============================================
// Actions
// ============================================
const toggleSidebar = () => {
    isCollapsed.value = !isCollapsed.value;
};

const setActiveItem = (id: string) => {
    activeItem.value = id;
};
</script>

<template>
    <!-- Sidebar Wrapper - always 64px in layout flow -->
    <div class="relative h-screen w-16 shrink-0">
        <!-- Actual Sidebar - positioned absolutely, expands to overlay content -->
        <aside
            :class="[
                'absolute top-0 left-0 z-20 flex h-screen flex-col bg-sidebar text-white transition-[width] duration-300 ease-in-out',
                isCollapsed ? 'w-16' : 'w-64',
            ]"
        >
            <!-- Toggle Button (Drawer Handle) -->
            <button
                @click="toggleSidebar"
                :class="[
                    'group absolute -right-[18px] z-40 flex h-8 w-4.5 cursor-pointer items-center justify-center rounded-r-[10px] bg-sidebar transition-[colors,top] duration-300 ease-in-out hover:bg-sidebar/20',
                    isCollapsed ? 'top-20' : 'top-23',
                ]"
            >
                <ChevronLeft v-if="!isCollapsed" class="h-4 w-4 text-white group-hover:text-black" />
                <ChevronRight v-else class="h-4 w-4 text-white group-hover:text-black" />
            </button>

            <!-- Header: Event Selector (Static) -->
            <div :class="['py-4', isCollapsed ? 'px-2' : 'px-4']">
                <div
                    :class="[
                        'flex items-center rounded-[18px] bg-eventlink transition-[width,height,padding,gap] duration-300 ease-in-out',
                        isCollapsed ? 'h-[50px] w-[50px] justify-center p-0' : 'w-full gap-3 p-3',
                    ]"
                >
                    <Icon icon="material-symbols:star" class="shrink-0 text-white" style="width: 35px; height: 35px" />
                    <div
                        class="min-w-0 flex-1 overflow-hidden transition-opacity duration-100"
                        :class="isCollapsed ? 'opacity-0 delay-0' : 'opacity-100 delay-200'"
                        :style="{ display: isCollapsed ? 'none' : 'block' }"
                    >
                        <div class="truncate font-semibold text-white">{{ mockEvent.name }}</div>
                        <div class="truncate text-xs text-white/70">{{ mockEvent.date }}</div>
                    </div>
                </div>
            </div>

            <!-- Content: Navigation -->
            <nav :class="['mt-8 flex-1 overflow-hidden', isCollapsed ? 'px-2' : 'px-4']">
                <ul class="flex flex-col space-y-2">
                    <li v-for="item in navItems" :key="item.id" class="w-full">
                        <button
                            @click="setActiveItem(item.id)"
                            :class="[
                                'flex cursor-pointer items-center rounded-[18px] transition-[width,height,padding,gap,background-color] duration-300 ease-in-out',
                                activeItem === item.id ? 'bg-white/20' : 'hover:bg-white/10',
                                isCollapsed ? 'h-[50px] w-[50px] justify-center' : 'w-full gap-4 p-3',
                            ]"
                        >
                            <component :is="item.icon" class="shrink-0" />
                            <span
                                class="font-medium whitespace-nowrap transition-opacity duration-100"
                                :class="isCollapsed ? 'opacity-0 delay-0' : 'opacity-100 delay-200'"
                                :style="{ display: isCollapsed ? 'none' : 'inline' }"
                            >
                                {{ item.title }}
                            </span>
                        </button>
                    </li>
                </ul>
            </nav>

            <!-- Footer: Settings -->
            <div :class="['flex py-4', isCollapsed ? 'px-2' : 'px-4']">
                <button
                    :class="[
                        'flex cursor-pointer items-center rounded-[18px] transition-[width,height,padding,gap,background-color] duration-300 ease-in-out hover:bg-white/10',
                        isCollapsed ? 'h-[50px] w-[50px] justify-center' : 'w-full gap-3 p-3',
                    ]"
                >
                    <Icon icon="material-symbols:settings-outline" class="shrink-0 text-white" style="width: 30px; height: 30px" />
                    <span
                        class="font-medium text-white transition-opacity duration-100"
                        :class="isCollapsed ? 'opacity-0 delay-0' : 'opacity-100 delay-200'"
                        :style="{ display: isCollapsed ? 'none' : 'inline' }"
                    >
                        Settings
                    </span>
                </button>
            </div>
        </aside>

        <!-- Dark overlay when expanded -->
        <div v-if="!isCollapsed" class="fixed inset-0 left-16 z-10 bg-black/88 transition-opacity duration-300 ease-in-out" @click="toggleSidebar" />
    </div>
</template>
