<script setup lang="ts">
import { Icon } from '@iconify/vue';
import { computed } from 'vue';

interface Props {
    title: string;
    memberCount?: number;
    pendingInvitationsCount?: number;
    inviteButtonLabel?: string;
    showActionButton?: boolean;
    teamId?: string;
    isCoreTeam?: boolean;
    canUpdate?: boolean;
    showMenu?: boolean;
    showInviteButton?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    pendingInvitationsCount: 0,
    inviteButtonLabel: 'Invite Members',
    showActionButton: false,
    canUpdate: true,
    showMenu: true,
    showInviteButton: true,
});

const emit = defineEmits<{
    'edit-access': [];
    'invite-members': [];
    delete: [];
}>();

const dropdownItems = computed(() => {
    const items = [];

    // Only show edit access if user has permission
    if (props.canUpdate) {
        items.push({
            label: 'Edit team access',
            icon: 'heroicons:key-20-solid',
            onSelect: () => emit('edit-access'),
        });
    }

    items.push({
        label: 'Invite Members',
        icon: 'heroicons:user-group-20-solid',
        onSelect: () => emit('invite-members'),
    });

    // Only show delete option for non-core teams
    if (!props.isCoreTeam) {
        items.push({
            label: 'Delete team',
            icon: 'heroicons:trash-20-solid',
            color: 'error' as const,
            onSelect: () => emit('delete'),
        } as typeof items[0]);
    }

    return items;
});
</script>

<template>
    <div class="rounded-[18px] bg-white p-[20px] shadow-[0px_5px_15px_0px_rgba(0,0,0,0.1)]">
        <div class="flex items-start justify-between gap-2">
            <div class="flex min-w-0 flex-col">
                <h3 class="truncate text-[18px] font-normal text-black">{{ title }}</h3>
                <p v-if="memberCount !== undefined" class="text-[16px] font-light text-black">
                    {{ memberCount }} {{ memberCount === 1 ? 'Member' : 'Members' }}
                </p>
            </div>
            <!-- Custom action button slot (e.g., "Manage Access" gradient button) -->
            <slot v-if="showActionButton" name="action" />
            <!-- Dropdown menu (hidden in edit mode when showMenu is false) -->
            <UDropdownMenu
                v-else-if="showMenu"
                :items="dropdownItems"
                :ui="{
                    content: 'min-w-[180px]',
                }"
            >
                <button class="rounded-full p-1 transition-opacity hover:opacity-70">
                    <Icon icon="mdi:dots-vertical" class="h-[25px] w-[25px] text-black" />
                </button>
            </UDropdownMenu>
            <!-- Static button when menu is hidden -->
            <button v-else class="rounded-full p-1 transition-opacity hover:opacity-70" disabled>
                <Icon icon="mdi:dots-vertical" class="h-[25px] w-[25px] text-gray-300" />
            </button>
        </div>
        <slot />

        <!-- Bottom section for invite button or pending status (hidden in edit mode) -->
        <div
            v-if="showInviteButton && ((memberCount === 0 && pendingInvitationsCount === 0) || pendingInvitationsCount > 0)"
            class="mt-4 flex justify-end"
        >
            <!-- Invite button (when 0 members and 0 pending) -->
            <button
                v-if="memberCount === 0 && pendingInvitationsCount === 0"
                type="button"
                :aria-label="inviteButtonLabel"
                class="flex items-center gap-2 rounded-[8px] bg-[#77cbdb] px-[10px] py-[5px] shadow-[0px_5px_20px_0px_rgba(0,0,0,0.1)] transition-opacity hover:opacity-80"
                @click="emit('invite-members')"
            >
                <Icon icon="mdi:person-add" class="h-[18px] w-[18px] text-white" />
                <span class="text-[14px] font-normal text-white">{{ inviteButtonLabel }}</span>
            </button>

            <!-- Pending Members text - CLICKABLE (when there are pending invites) -->
            <button
                v-else
                type="button"
                :aria-label="`View ${pendingInvitationsCount} pending invitation${pendingInvitationsCount > 1 ? 's' : ''}`"
                class="text-[14px] font-normal text-[#6bcad9] hover:underline"
                @click="emit('invite-members')"
            >
                Pending Members ({{ pendingInvitationsCount }})
            </button>
        </div>
    </div>
</template>
