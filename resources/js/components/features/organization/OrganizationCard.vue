<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import type { UserOrganization } from '@/types';
import { Icon } from '@iconify/vue';

interface Props {
    organization: UserOrganization;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    enter: [organization: UserOrganization];
    delete: [organization: UserOrganization];
}>();

const formatRole = (role: UserOrganization['role']): string => {
    const roleMap: Record<UserOrganization['role'], string> = {
        owner: 'Primary Owner',
        co_owner: 'Co-Owner',
        admin: 'Admin',
        member: 'Member',
    };
    return roleMap[role];
};

const getDropdownItems = () => {
    const items = [];

    if (props.organization.role === 'owner') {
        items.push({
            label: 'Delete Organization',
            icon: 'heroicons:trash-20-solid',
            color: 'error' as const,
            onSelect: () => emit('delete', props.organization),
        });
    }

    return items;
};

const hasMenuItems = props.organization.role === 'owner';
</script>

<template>
    <div class="flex flex-col items-start gap-[10px] rounded-xl bg-white p-5 shadow-sm">
        <!-- Gradient Header with Organization Name and Role Badge -->
        <div class="relative flex h-[168px] w-full items-center justify-center self-stretch rounded-[10px] bg-eventlink">
            <!-- Role Badge -->
            <span
                class="absolute top-2 right-2 rounded-md bg-white/20 px-1.5 py-0.5 text-[10px] font-medium text-white sm:top-3 sm:right-3 sm:rounded-lg sm:px-2 sm:py-1 sm:text-xs lg:px-3 lg:py-1 lg:text-sm"
            >
                {{ formatRole(organization.role) }}
            </span>
            <h2 class="px-2 text-center font-sans text-xl font-medium text-white sm:text-2xl md:text-3xl">{{ organization.name }}</h2>
        </div>

        <!-- Organization Description Row -->
        <div class="flex w-full items-start justify-between">
            <!-- Organization Description/Name -->
            <p class="font-sans text-lg font-normal text-black">
                {{ organization.description || organization.name }}
            </p>

            <!-- More Options Dropdown Menu -->
            <UDropdownMenu
                v-if="hasMenuItems"
                :items="getDropdownItems()"
                :ui="{
                    content: 'min-w-[180px]',
                }"
            >
                <button class="rounded-full p-1 transition-colors hover:bg-gray-100">
                    <Icon icon="heroicons:ellipsis-vertical-20-solid" class="h-5 w-5 text-gray-400" />
                </button>
            </UDropdownMenu>
            <!-- Show static button for members (no menu options available) -->
            <button v-else class="rounded-full p-1 transition-colors hover:bg-gray-100" disabled>
                <Icon icon="heroicons:ellipsis-vertical-20-solid" class="h-5 w-5 text-gray-300" />
            </button>
        </div>

        <!-- Stats and Enter Workspace Row -->
        <div class="flex w-full items-end justify-between">
            <!-- Stats Column -->
            <div class="flex flex-col gap-1">
                <!-- Events Count -->
                <div class="flex items-center gap-2">
                    <Icon icon="mdi:calendar" class="h-5 w-5 text-black" />
                    <span class="font-sans text-base font-light text-black">
                        {{ organization.events_count }} {{ organization.events_count === 1 ? 'event' : 'events' }}
                    </span>
                </div>

                <!-- Members Count -->
                <div class="flex items-center gap-2">
                    <Icon icon="mdi:account-group" class="h-5 w-5 text-black" />
                    <span class="font-sans text-base font-light text-black">
                        {{ organization.members_count }} {{ organization.members_count === 1 ? 'member' : 'members' }}
                    </span>
                </div>
            </div>

            <!-- Enter Workspace Button -->
            <Button variant="primary" size="xs" class="bg-eventlink text-xs sm:px-3 sm:py-1.5 sm:text-sm" @click="emit('enter', organization)">
                Enter Workspace
            </Button>
        </div>
    </div>
</template>
