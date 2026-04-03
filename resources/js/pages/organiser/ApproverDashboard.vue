<script setup lang="ts">
import ApproverOverview from '@/components/features/organiser/ApproverOverview.vue';
import ApproverTaskTracker from '@/components/features/organiser/ApproverTaskTracker.vue';
import OrganiserLayout from '@/layouts/OrganiserLayout.vue';
import { Head } from '@inertiajs/vue3';

interface Team {
    id: string;
    name: string;
    description?: string;
    is_core_team: boolean;
    members_count: number;
}

interface Event {
    id: string;
    name: string;
    slug: string;
    status: string;
    start_date: string;
    end_date: string;
}

interface Approver {
    id: string;
    name: string;
    email: string;
    avatar?: string;
}

interface Organization {
    id: string;
    slug: string;
    name: string;
    logo_url?: string;
}

const props = defineProps<{
    organization: Organization;
    approver?: Approver | null;
    teams?: Team[];
    events?: Event[];
}>();
</script>

<template>
    <Head title="Approver Dashboard" />

    <OrganiserLayout>
        <div class="flex flex-col gap-8">
            <!-- Approver Overview (similar to Event Details) -->
            <ApproverOverview
                :approver="approver"
                :organization="organization"
                :events="events"
            />

            <!-- Task Tracker -->
            <ApproverTaskTracker :teams="teams" />
        </div>
    </OrganiserLayout>
</template>
