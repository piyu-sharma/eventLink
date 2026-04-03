<script setup lang="ts">
import BaseModal from '@/components/ui/Modal/BaseModal.vue';
import { watchEffect } from 'vue';

interface Props {
    open: boolean;
    title?: string;
    subtitle?: string;
}

const props = withDefaults(defineProps<Props>(), {
    title: 'Invitation sent!',
    subtitle: 'Wait for the co-owner(s) to respond and onboard.',
});

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const closeModal = () => {
    emit('update:open', false);
};

// Auto-dismiss after 5 seconds
watchEffect((onCleanup) => {
    if (props.open) {
        const timer = setTimeout(() => {
            closeModal();
        }, 5000);

        onCleanup(() => clearTimeout(timer));
    }
});
</script>

<template>
    <BaseModal
        :open="open"
        title="Invitation Sent"
        description="Your invitation has been sent successfully"
        size="md"
        :show-close="false"
        content-class="sm:max-w-[510px]"
        body-class="p-10"
        @update:open="emit('update:open', $event)"
    >
        <div class="flex flex-col items-center gap-4">
            <!-- Check Circle Icon -->
            <svg width="44" height="44" viewBox="0 0 44 44" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="22" cy="22" r="22" fill="#36C1AA" />
                <path
                    d="M13 22L19 28L31 16"
                    stroke="white"
                    stroke-width="3"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                />
            </svg>

            <!-- Title -->
            <h2 class="text-lg font-medium text-black">{{ title }}</h2>

            <!-- Subtitle -->
            <p class="max-w-[250px] text-center text-base font-light text-black">
                {{ subtitle }}
            </p>
        </div>
    </BaseModal>
</template>
