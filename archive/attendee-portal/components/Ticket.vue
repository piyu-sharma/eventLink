<script setup lang="ts">
import ContactCard from '@/components/shared/display/ContactCard.vue';
import TicketBarcode from '@/components/shared/display/TicketBarcode.vue';
import { ref } from 'vue';

interface UserData {
    full_name?: string;
    display_name: string;
    job_title?: string;
    organization?: string;
    based_location?: string;
    avatar_path?: string | null;
    events_count?: number;
    connections_count?: number;
}

defineProps<{
    ticketCode: string;
    userData?: UserData;
    colorGradient?: string;
}>();

const ticketRef = ref<HTMLElement | null>(null);

defineExpose({
    ticketRef,
});
</script>

<template>
    <div ref="ticketRef" class="flex flex-col gap-0 py-5">
        <!-- Contact Card -->
        <ContactCard :user-data="userData" :color-gradient="colorGradient ?? 'linear-gradient(90deg, #4B2976 18%, #B53A70 100%)'" />

        <!-- Barcode -->
        <TicketBarcode :ticket-code="ticketCode" />
    </div>
</template>
