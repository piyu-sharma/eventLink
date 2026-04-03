<script setup lang="ts">
import TeamController from '@/actions/App/Http/Controllers/TeamController';
import BaseModal from '@/components/ui/Modal/BaseModal.vue';
import Button from '@/components/ui/Button.vue';
import type { Auth } from '@/types';
import { Icon } from '@iconify/vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

interface OrganizationMember {
    id: string;
    name: string;
    email: string;
    avatar: string | null;
    title: string | null;
    role: 'owner' | 'co_owner' | 'admin' | 'member';
    teamIds: string[];
}

interface SelectedMember {
    id?: string;
    email: string;
    name?: string;
    role?: string;
    isNew: boolean;
}

interface Props {
    open: boolean;
    organizationSlug: string;
    teamId: string;
    teamName: string;
    organizationMembers: OrganizationMember[];
}

const props = defineProps<Props>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    success: [message: string];
    error: [message: string];
}>();

// Get current user for self-invite prevention
const page = usePage<{ auth: Auth; flash?: { success?: string } }>();
const currentUser = computed(() => page.props.auth?.user);

const selectedMembers = ref<SelectedMember[]>([]);
const emailInput = ref('');
const emailInputRef = ref<HTMLInputElement | null>(null);

const form = useForm({
    existingMemberIds: [] as string[],
    newEmails: [] as string[],
});

// Role display configuration
const roleConfig: Record<string, { label: string; color: string }> = {
    owner: { label: 'Primary Owner', color: 'text-[#36c1aa]' },
    co_owner: { label: 'Co-Owner', color: 'text-[#3082b5]' },
    admin: { label: 'Admin', color: 'text-[#f2b13a]' },
    member: { label: 'Member', color: 'text-gray-500' },
};

// Filter available members (not already selected, and eligible to join this team)
const availableMembers = computed(() =>
    props.organizationMembers.filter((m) => {
        // Already selected? Hide from list
        if (selectedMembers.value.some((s) => s.id === m.id)) return false;

        // Already in THIS team? Hide from list
        if (m.teamIds.includes(props.teamId)) return false;

        // Admins/Owners/Co-owners can be in multiple teams (including themselves)
        if (['owner', 'co_owner', 'admin'].includes(m.role)) {
            return true;
        }

        // Regular members can't add themselves (they can only be in one team)
        if (currentUser.value && m.id === currentUser.value.id) return false;

        // Regular members can only be in ONE team - show only if not assigned to any team yet
        return m.teamIds.length === 0;
    })
);

// Computed for error display accessibility
const hasErrors = computed(() => !!form.errors.existingMemberIds || !!form.errors.newEmails || !!form.errors.team);

const closeModal = () => {
    emit('update:open', false);
    selectedMembers.value = [];
    emailInput.value = '';
    form.reset();
    form.clearErrors();
};

const addExistingMember = (member: OrganizationMember) => {
    selectedMembers.value.push({
        id: member.id,
        email: member.email,
        name: member.name,
        role: member.role,
        isNew: false,
    });
};

const addNewEmail = () => {
    const email = emailInput.value.trim();
    if (!email) return;

    // Basic email validation
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) return;

    // Check if trying to add own email (self-invite prevention for regular members only)
    // Owners/co-owners/admins CAN add themselves to multiple teams
    if (currentUser.value && currentUser.value.email.toLowerCase() === email.toLowerCase()) {
        const currentMember = props.organizationMembers.find((om) => om.id === currentUser.value?.id);
        if (!currentMember || !['owner', 'co_owner', 'admin'].includes(currentMember.role)) {
            emailInput.value = '';
            return;
        }
    }

    // Check if already added
    if (selectedMembers.value.some((m) => m.email.toLowerCase() === email.toLowerCase())) return;

    // Check if already an org member
    const existingMember = props.organizationMembers.find((m) => m.email.toLowerCase() === email.toLowerCase());
    if (existingMember) {
        // Block self-add only for regular members (owners/co-owners/admins can add themselves)
        if (currentUser.value && existingMember.id === currentUser.value.id) {
            if (!['owner', 'co_owner', 'admin'].includes(existingMember.role)) {
                emailInput.value = '';
                return;
            }
        }
        addExistingMember(existingMember);
    } else {
        selectedMembers.value.push({
            email,
            isNew: true,
        });
    }

    emailInput.value = '';
};

const handleKeyDown = (event: KeyboardEvent) => {
    if (event.key === 'Enter') {
        event.preventDefault();
        addNewEmail();
    }
    // Backspace on empty input removes last chip
    if (event.key === 'Backspace' && emailInput.value === '' && selectedMembers.value.length > 0) {
        removeMember(selectedMembers.value.length - 1);
    }
};

const removeMember = (index: number) => {
    selectedMembers.value.splice(index, 1);
};

const getRoleLabel = (member: SelectedMember): string => {
    if (member.isNew) return '(new)';
    return `(${roleConfig[member.role || 'member']?.label || 'Member'})`;
};

const getRoleColor = (member: SelectedMember): string => {
    if (member.isNew) return 'text-gray-500';
    return roleConfig[member.role || 'member']?.color || 'text-gray-500';
};

const handleSubmit = () => {
    // Filter out members already in this team (defense in depth)
    const eligibleMembers = selectedMembers.value.filter((m) => {
        if (m.isNew) return true;
        const orgMember = props.organizationMembers.find((om) => om.id === m.id);
        return orgMember && !orgMember.teamIds.includes(props.teamId);
    });

    form.existingMemberIds = eligibleMembers.filter((m) => !m.isNew).map((m) => m.id!);
    form.newEmails = eligibleMembers.filter((m) => m.isNew).map((m) => m.email);

    form.post(TeamController.inviteMembers.url([props.organizationSlug, props.teamId]), {
        preserveScroll: true,
        onSuccess: (response) => {
            selectedMembers.value = [];
            emailInput.value = '';
            form.reset();
            emit('update:open', false);
            // Pass the flash message to parent
            const flashMessage = (response.props as { flash?: { success?: string } }).flash?.success || 'Team updated successfully.';
            emit('success', flashMessage);
        },
        onError: (errors) => {
            // Handle team not found error
            if (errors.team) {
                emit('update:open', false);
                emit('error', errors.team);
            }
            // Other validation errors are displayed inline via form.errors
        },
    });
};

// Access rules info
const accessRules = [
    'Members can belong to only one team at a time',
    'Members must be moved to a different team before joining another.',
    'Owners and Admins may belong to multiple teams',
    'Team membership defines what users can edit and execute',
    'Organization roles define administrative authority',
];

// Reset state when modal opens
watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            selectedMembers.value = [];
            emailInput.value = '';
            form.reset();
            form.clearErrors();
        }
    }
);
</script>

<template>
    <BaseModal
        :open="open"
        :title="`Invite Members to &quot;${teamName}&quot;`"
        description="Invite people to work in this team."
        size="5xl"
        :show-close="false"
        body-class="p-10"
        @update:open="emit('update:open', $event)"
    >
        <form class="flex flex-col gap-6" @submit.prevent="handleSubmit">
            <!-- Modal Header -->
            <div class="flex flex-col items-center gap-[5px] py-5 text-center">
                <p class="text-[18px] font-light text-black">Invite people to work in this team.</p>
                <h2 class="text-[28px] font-medium text-black">Invite Members to "{{ teamName }}"</h2>
            </div>

            <!-- Invite via Email Section -->
            <div class="flex flex-col gap-2">
                <label id="email-input-label" class="text-[18px] font-semibold text-black">Invite via Email</label>
                <div
                    class="flex min-h-[52px] flex-wrap gap-2 rounded-lg border border-[#d9d9d9] bg-white p-[10px]"
                    :class="{ 'border-red-500': hasErrors }"
                    role="listbox"
                    aria-label="Selected members and email addresses"
                >
                    <!-- Selected Member Chips -->
                    <div
                        v-for="(member, index) in selectedMembers"
                        :key="member.email"
                        role="option"
                        :tabindex="0"
                        class="flex items-center gap-1 rounded-xl bg-[#f8f8f8] px-3 py-1 focus:outline-none focus:ring-2 focus:ring-primary"
                        @keydown.delete="removeMember(index)"
                        @keydown.backspace="removeMember(index)"
                    >
                        <span class="text-sm text-[#1b1d1f]">{{ member.email }}</span>
                        <span :class="['text-sm', getRoleColor(member)]">{{ getRoleLabel(member) }}</span>
                        <button
                            type="button"
                            class="ml-1 flex h-4 w-4 items-center justify-center text-gray-400 hover:text-gray-600"
                            :aria-label="`Remove ${member.email}`"
                            @click="removeMember(index)"
                        >
                            <Icon icon="mdi:close" class="h-4 w-4" />
                        </button>
                    </div>
                    <!-- Email Input -->
                    <input
                        ref="emailInputRef"
                        v-model="emailInput"
                        type="email"
                        placeholder="Enter email address..."
                        class="min-w-[200px] flex-1 border-none bg-transparent text-sm outline-none placeholder:text-gray-400"
                        aria-labelledby="email-input-label"
                        :aria-describedby="hasErrors ? 'email-input-errors' : undefined"
                        :aria-invalid="hasErrors"
                        @keydown="handleKeyDown"
                        @blur="addNewEmail"
                    />
                </div>
                <!-- Error messages with ID for aria-describedby -->
                <div v-if="hasErrors" id="email-input-errors" role="alert">
                    <span v-if="form.errors.existingMemberIds" class="block text-xs text-red-500">
                        {{ form.errors.existingMemberIds }}
                    </span>
                    <span v-if="form.errors.newEmails" class="block text-xs text-red-500">
                        {{ form.errors.newEmails }}
                    </span>
                    <span v-if="form.errors.team" class="block text-xs text-red-500">
                        {{ form.errors.team }}
                    </span>
                </div>
            </div>

            <!-- Two Column Layout -->
            <div class="flex justify-between gap-5">
                <!-- Existing Members Card -->
                <div
                    class="flex w-[380px] flex-col gap-[10px] rounded-[10px] bg-white p-[10px] shadow-[0px_5px_15px_0px_rgba(0,0,0,0.1)]"
                >
                    <h3 class="text-[18px] font-semibold text-black">Existing Members</h3>
                    <div class="max-h-[200px] overflow-y-auto">
                        <div v-if="availableMembers.length === 0" class="py-4 text-center text-sm text-gray-500">
                            All members are assigned to teams or already added
                        </div>
                        <div
                            v-for="member in availableMembers"
                            :key="member.id"
                            class="flex items-center gap-[10px] rounded-[10px] py-2"
                        >
                            <!-- Avatar -->
                            <div class="h-12 w-12 shrink-0 overflow-hidden rounded-full bg-black">
                                <img
                                    v-if="member.avatar"
                                    :src="member.avatar"
                                    :alt="member.name"
                                    class="h-full w-full object-cover"
                                />
                                <div v-else class="flex h-full w-full items-center justify-center">
                                    <Icon icon="mdi:account-group" class="h-6 w-6 text-white" />
                                </div>
                            </div>
                            <!-- Info -->
                            <div class="flex min-w-0 flex-1 flex-col">
                                <span class="truncate text-sm font-medium text-[#0d0b2b]">{{ member.name }}</span>
                                <div class="flex items-center gap-1 text-sm">
                                    <span :class="roleConfig[member.role]?.color || 'text-gray-500'">
                                        {{ roleConfig[member.role]?.label || 'Member' }}
                                    </span>
                                    <span v-if="member.title" class="text-[#7a7a7a]">| {{ member.title }}</span>
                                </div>
                            </div>
                            <!-- Action Menu -->
                            <UDropdownMenu
                                :items="[
                                    {
                                        label: 'Add to invites',
                                        icon: 'heroicons:plus-20-solid',
                                        onSelect: () => addExistingMember(member),
                                    },
                                ]"
                            >
                                <button type="button" class="p-1">
                                    <Icon icon="mdi:dots-vertical" class="h-[25px] w-[25px] text-black" />
                                </button>
                            </UDropdownMenu>
                        </div>
                    </div>
                </div>

                <!-- How access works Panel -->
                <div class="w-[388px] rounded-[10px] bg-white p-[10px]">
                    <h3 class="mb-2 text-[18px] font-semibold text-black">How access works</h3>
                    <ul class="list-inside list-disc space-y-1 text-sm font-light leading-[18px] text-black">
                        <li v-for="(rule, index) in accessRules" :key="index">{{ rule }}</li>
                    </ul>
                </div>
            </div>

            <!-- Footer -->
            <div class="flex items-center justify-between pt-4">
                <Button type="button" variant="ghost" class="text-[18px] font-light text-[#323232]" @click="closeModal">
                    Cancel
                </Button>
                <Button
                    type="submit"
                    variant="primary"
                    :disabled="form.processing || selectedMembers.length === 0"
                    :loading="form.processing"
                    class="rounded-[10px] bg-eventlink px-5 py-[5px] text-[18px] font-medium text-white"
                >
                    {{ form.processing ? 'Sending...' : 'Send Invites' }}
                </Button>
            </div>
        </form>
    </BaseModal>
</template>
