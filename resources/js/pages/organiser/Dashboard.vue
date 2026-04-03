<script setup lang="ts">
import EventDetails from '@/components/features/organiser/EventDetails.vue';
import TaskTracker from '@/components/features/organiser/TaskTracker.vue';
import TeamDriveCard from '@/components/features/organiser/TeamDriveCard.vue';
import OrganiserLayout from '@/layouts/OrganiserLayout.vue';
import { Head } from '@inertiajs/vue3';

interface ContactLink {
    platform: string;
    link: string;
}

interface Team {
    id: string;
    name: string;
}

interface EventData {
    name: string;
    slug: string;
    description: string;
    coverImage?: string;
    startDate: string;
    startTime: string;
    endDate: string;
    endTime: string;
    location: string;
    involvementTypes: string[];
    team: string[];
    contactLinks: ContactLink[];
}

const props = defineProps<{
    event: EventData;
    teams?: Team[];
}>();
</script>

<template>
    <Head title="EventIQ Workspace" />

    <OrganiserLayout>
        <div class="flex flex-col gap-8">
            <!-- <OnboardingStepper :current-step="2" /> -->
            <EventDetails v-bind="event" />
            <TaskTracker :teams="teams" />
            <TeamDriveCard />
        </div>
    </OrganiserLayout>
</template>
