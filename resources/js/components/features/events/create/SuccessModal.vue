<script setup lang="ts">
import CelebrationStars from '@/components/shared/display/CelebrationStars.vue';
import BaseModal from '@/components/ui/Modal/BaseModal.vue';

interface Props {
    open: boolean;
}

defineProps<Props>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    close: [];
}>();
</script>

<template>
    <BaseModal
        :open="open"
        size="md"
        body-class="p-10"
        @update:open="emit('update:open', $event)"
    >
        <div class="flex flex-col items-center gap-4 text-center">
            <CelebrationStars size="sm" />
            <h2 class="text-2xl font-bold text-black">Event created, welcome!</h2>
        </div>
    </BaseModal>
</template>
