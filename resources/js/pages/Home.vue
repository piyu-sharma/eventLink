<script setup lang="ts">
import EventController from '@/actions/App/Http/Controllers/EventController';
import PortalCard from '@/components/shared/display/PortalCard.vue';
import MainLayout from '@/layouts/MainLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

// Background images for organizer portals
const organizationsBackground = '/storage/backgrounds/portal-organizations-bg.png';
const eventsBackground = '/storage/backgrounds/portal-events-bg.png';

// Organizer portal cards configuration
const organizerPortals = [
    {
        label: 'My Organizations',
        ctaText: 'Manage Workspace',
        route: '/organizations',
        backgroundImage: organizationsBackground,
        overlayOpacity: 0.55,
    },
    {
        label: 'My Events',
        ctaText: 'Enter All Events',
        route: EventController.index.url(),
        backgroundImage: eventsBackground,
        overlayOpacity: 0.44,
    },
];

// Invite-only portals (hardcoded as per design)
const inviteOnlyPortals = [
    { label: 'Speaker', description: 'Inspiration Portal' },
    { label: 'Sponsor', description: 'Supporting Portal' },
    { label: 'Crew', description: 'Hands-On Portal' },
    { label: 'Exhibitor', description: 'Showcasing Portal' },
];
</script>

<template>
    <Head title="Event Portals" />

    <MainLayout>
        <div class="flex flex-col gap-[40px]">
            <!-- Event Organizer Portals Section -->
            <div class="rounded-[20px] bg-[rgba(239,246,255,0.1)] p-[40px] shadow-[0px_5px_15px_0px_rgba(0,0,0,0.1)]">
                <div class="flex flex-col items-center gap-[40px]">
                    <h1 class="text-center text-[32px] font-medium text-white">Event Organizer Portals</h1>

                    <div class="flex w-full gap-[40px]">
                        <Link
                            v-for="portal in organizerPortals"
                            :key="portal.label"
                            :href="portal.route"
                            prefetch
                            class="flex-1"
                        >
                            <PortalCard
                                :label="portal.label"
                                description=""
                                :cta-text="portal.ctaText"
                                :background-image="portal.backgroundImage"
                                :overlay-opacity="portal.overlayOpacity"
                                variant="image"
                            />
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Other EventLink Portals Section -->
            <div class="flex flex-col gap-[30px]">
                <h2 class="py-[10px] text-[28px] font-medium text-white">Other EventLink portals (Invite-Only)</h2>

                <div class="flex gap-[20px]">
                    <PortalCard
                        v-for="portal in inviteOnlyPortals"
                        :key="portal.label"
                        class="flex-1"
                        :label="portal.label"
                        :description="portal.description"
                        disabled
                    />
                </div>
            </div>
        </div>
    </MainLayout>
</template>
