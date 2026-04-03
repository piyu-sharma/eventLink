<script setup lang="ts">
import Avatar from '@/components/ui/Avatar.vue';
import Button from '@/components/ui/Button.vue';
import BaseModal from '@/components/ui/Modal/BaseModal.vue';
import { getInitials } from '@/composables/useInitials';
import type { Auth, Team, TeamsPageManagement } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

interface Props {
    open: boolean;
    team: Team | null;
    management: TeamsPageManagement;
    loading?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    loading: false,
});

const emit = defineEmits<{
    'update:open': [value: boolean];
    confirm: [];
}>();

// Get current user with proper typing
const page = usePage<{ auth: Auth }>();
const currentUser = computed(() => page.props.auth?.user);

// Determine current user's role
const currentUserRole = computed(() => {
    const userId = currentUser.value?.id;
    if (!userId) return 'Member';
    if (props.management.owner?.id === userId) return 'Primary Owner';
    if (props.management.coOwner?.id === userId) return 'Co-Owner';
    if (props.management.admins?.some((a) => a.id === userId)) return 'Admin';
    return 'Member';
});

const handleCancel = () => {
    if (props.loading) return;
    emit('update:open', false);
};

const handleConfirm = () => {
    emit('confirm');
};
</script>

<template>
    <BaseModal
        :open="open && team !== null"
        size="lg"
        :show-close="false"
        :content-class="'!rounded-[20px] !shadow-[0px_5px_25px_0px_rgba(0,0,0,0.3)] !ring-0'"
        body-class="p-10"
        @update:open="emit('update:open', $event)"
    >
        <div class="flex flex-col items-center gap-[10px]">
            <!-- Avatar Section -->
            <div class="flex flex-col items-center justify-center gap-[5px] py-5">
                <Avatar
                    :src="currentUser?.avatar_path"
                    :text="getInitials(currentUser?.display_name || currentUser?.full_name || currentUser?.name || '')"
                    class="size-[54px]"
                />
                <p class="text-center text-[14px] text-black">{{ currentUserRole }}</p>
            </div>

            <!-- Title -->
            <h2 class="w-full text-center text-[18px] font-medium text-black">Confirm deleting the "{{ team?.name }}" team?</h2>

            <!-- Description (Bold first sentence, regular second) -->
            <p class="max-w-[400px] text-center text-[14px] leading-[20px] text-black">
                <span class="font-semibold">The users in this team will also be removed from the Organization and its Drive.</span>
                <span class="font-normal"> We recommend transferring the users to another team before performing this action.</span>
            </p>

        </div>

        <!-- Footer -->
        <template #footer>
            <Button variant="ghost" class="text-[#777] hover:bg-transparent hover:text-[#555]" :disabled="loading" @click="handleCancel">
                Cancel
            </Button>
            <Button class="rounded-[10px] bg-[#ca471e] text-white hover:bg-[#b5391a] hover:brightness-100" :loading="loading" @click="handleConfirm">
                {{ loading ? 'Deleting...' : 'Confirm Delete' }}
            </Button>
        </template>
    </BaseModal>
</template>
