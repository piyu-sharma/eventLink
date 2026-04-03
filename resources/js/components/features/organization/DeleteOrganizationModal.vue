<script setup lang="ts">
import OrganizationController from '@/actions/App/Http/Controllers/OrganizationController';
import { ConfirmModal } from '@/components/ui/Modal';
import type { UserOrganization } from '@/types';
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';

interface Props {
    open: boolean;
    organization: UserOrganization | null;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    confirm: [];
}>();

const isDeleting = ref(false);

const handleDelete = () => {
    if (!props.organization) return;

    isDeleting.value = true;
    router.delete(OrganizationController.destroy.url(props.organization), {
        preserveScroll: true,
        onSuccess: () => {
            emit('update:open', false);
            emit('confirm');
        },
        onFinish: () => {
            isDeleting.value = false;
        },
    });
};
</script>

<template>
    <ConfirmModal
        :open="open"
        title="Delete Organization"
        variant="danger"
        confirm-text="Delete Organization"
        :loading="isDeleting"
        warning-content="This will permanently delete all organization data including events, members, and settings."
        @update:open="emit('update:open', $event)"
        @confirm="handleDelete"
    >
        <template #message>
            Are you sure you want to delete <strong class="text-gray-900">{{ organization?.name }}</strong>?
            This action cannot be undone. All events, teams, and data associated with this organization will be permanently deleted.
        </template>
    </ConfirmModal>
</template>
