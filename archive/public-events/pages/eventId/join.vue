<script setup lang="ts">
interface Props {
    eventId: string;
    eventName: string;
    logoUrl: string;
    userAvatar?: string;
    isAuthenticated?: boolean;
}

defineProps<Props>();
</script>

<template>
    <div>
        <!-- Main content area - ticket purchasing UI to be implemented -->
        <div class="min-h-screen px-4 py-6 sm:px-8 sm:py-8 md:px-12 lg:px-20 lg:py-10">
            <!-- Ticket purchasing UI will be added here -->
        </div>
    </div>
</template>
