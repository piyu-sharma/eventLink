<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import type { Event, EventStatus } from '@/types';
import { Icon } from '@iconify/vue';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

interface Props {
    event: Event;
    showOrganizationName?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    showOrganizationName: true,
});

const emit = defineEmits<{
    delete: [event: Event];
}>();

/**
 * Format date range for display
 * e.g., "2025, October 8-12" or "2025, October 8 - November 2"
 */
const formattedDateRange = computed(() => {
    if (!props.event.start_date) return 'Dates TBD';

    const startDate = new Date(props.event.start_date);
    const endDate = props.event.end_date ? new Date(props.event.end_date) : null;

    const startYear = startDate.getFullYear();
    const startMonth = startDate.toLocaleString('en-US', { month: 'long' });
    const startDay = startDate.getDate();

    if (!endDate) {
        return `${startYear}, ${startMonth} ${startDay}`;
    }

    const endYear = endDate.getFullYear();
    const endMonth = endDate.toLocaleString('en-US', { month: 'long' });
    const endDay = endDate.getDate();

    // Same year and month
    if (startYear === endYear && startMonth === endMonth) {
        if (startDay === endDay) {
            return `${startYear}, ${startMonth} ${startDay}`;
        }
        return `${startYear}, ${startMonth} ${startDay}-${endDay}`;
    }

    // Same year, different month
    if (startYear === endYear) {
        return `${startYear}, ${startMonth} ${startDay} - ${endMonth} ${endDay}`;
    }

    // Different year
    return `${startMonth} ${startDay}, ${startYear} - ${endMonth} ${endDay}, ${endYear}`;
});

/**
 * Status badge styling based on event status
 */
const statusBadgeClasses = computed(() => {
    const baseClasses = 'absolute top-3 right-3 px-5 py-[1px] rounded-[10px] text-[14px] text-white';

    const statusMap: Record<EventStatus, string> = {
        ongoing: `${baseClasses} bg-[rgba(239,246,255,0.2)] backdrop-blur-sm font-medium shadow-[0px_5px_15px_0px_rgba(0,0,0,0.1)]`,
        completed: `${baseClasses} bg-[#36c1aa] font-normal`,
        canceled: `${baseClasses} bg-[#ca471e] font-normal`,
    };

    return statusMap[props.event.status] || statusMap.ongoing;
});

/**
 * Format status label for display
 */
const statusLabel = computed(() => {
    const labels: Record<EventStatus, string> = {
        ongoing: 'Ongoing',
        completed: 'Completed',
        canceled: 'Canceled',
    };
    return labels[props.event.status] || 'Ongoing';
});

/**
 * Manage Event URL - navigates to EventIQ dashboard
 */
const manageEventUrl = computed(() => {
    return `/org/${props.event.organization_slug}/events/${props.event.slug}`;
});

const getDropdownItems = () => {
    const items = [
        {
            label: 'Edit Event',
            icon: 'heroicons:pencil-20-solid',
            onSelect: () => {
                // TODO: Implement edit event
            },
        },
    ];

    if (props.event.status === 'ongoing') {
        items.push({
            label: 'Cancel Event',
            icon: 'heroicons:x-circle-20-solid',
            color: 'error' as const,
            onSelect: () => {
                // TODO: Implement cancel event
            },
        });
    }

    return items;
};
</script>

<template>
    <div class="flex flex-col gap-[10px] rounded-[20px] bg-white p-5 shadow-1">
        <!-- Organization Name Badge -->
        <span v-if="showOrganizationName" class="rounded-[10px] bg-[#EFF6FF] py-0.5 text-center text-[16px] font-normal text-black">
            {{ event.organization_name }}
        </span>

        <!-- Cover Image / Gradient with Event Name -->
        <div class="relative flex h-[168px] w-full items-center justify-center self-stretch overflow-hidden rounded-[10px]">
            <!-- Cover Image or Gradient Fallback -->
            <img v-if="event.cover_image" :src="event.cover_image" :alt="event.name" class="h-full w-full object-cover" />
            <div v-else class="flex h-full w-full items-center justify-center bg-eventlink px-4">
                <h3 class="text-center text-xl font-medium text-white sm:text-2xl">{{ event.name }}</h3>
            </div>

            <!-- Status Badge -->
            <span :class="statusBadgeClasses">
                {{ statusLabel }}
            </span>
        </div>

        <!-- Event Title Row with Menu -->
        <div class="flex w-full items-start justify-between">
            <h3 class="line-clamp-2 text-lg font-normal text-black">
                {{ event.name }}
            </h3>

            <!-- More Options Dropdown Menu -->
            <UDropdownMenu
                :items="getDropdownItems()"
                :ui="{
                    content: 'min-w-[180px]',
                }"
            >
                <button class="rounded-full p-1 transition-colors hover:bg-gray-100">
                    <Icon icon="heroicons:ellipsis-vertical-20-solid" class="h-5 w-5 text-gray-400" />
                </button>
            </UDropdownMenu>
        </div>

        <div>
            <!-- Event Details -->
            <div class="flex w-full flex-col gap-1">
                <!-- Date -->
                <div class="flex items-center gap-2">
                    <Icon icon="mdi:calendar" class="h-5 w-5 text-black" />
                    <span class="text-sm font-light text-black">{{ formattedDateRange }}</span>
                </div>

                <!-- Attendees -->
                <div class="flex flex-row">
                    <div class="flex flex-1 items-center gap-2">
                        <Icon icon="mdi:account-group" class="h-5 w-5 text-black" />
                        <span class="text-sm font-light text-black">
                            {{ event.attendees }} {{ event.attendees === 1 ? 'attendee' : 'attendees' }}
                        </span>
                    </div>
                    <Link :href="manageEventUrl" class="w-fit">
                        <Button variant="primary" size="sm" class="w-full bg-eventlink"> Manage Event </Button>
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
