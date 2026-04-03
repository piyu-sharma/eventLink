<script setup lang="ts">
import CallAlertCard from './CallAlertCard.vue';
import TeamDriveCard from './TeamDriveCard.vue';

interface CallAlert {
    alertCount: number;
    message: string;
    linkText: string;
    timestamp: string;
    author: string;
}

interface Folder {
    name: string;
    link: string;
}

interface Props {
    callAlert: CallAlert;
    folders: Folder[];
}

defineProps<Props>();
</script>

<template>
    <section class="mt-10">
        <!-- Header -->
        <div class="py-10">
            <h2 class="text-2xl text-black">Workspaces</h2>
        </div>

        <!-- Cards Row -->
        <div class="flex items-start gap-5">
            <CallAlertCard v-bind="callAlert" />
            <TeamDriveCard :folders="folders" />
        </div>
    </section>
</template>
