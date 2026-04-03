<script setup lang="ts">
import OrganizationController from '@/actions/App/Http/Controllers/OrganizationController';
import BaseModal from '@/components/ui/Modal/BaseModal.vue';
import Button from '@/components/ui/Button.vue';
import Avatar from '@/components/ui/Avatar.vue';
import Checkbox from '@/components/ui/Checkbox.vue';
import { getInitials } from '@/composables/useInitials';
import { Icon } from '@iconify/vue';
import { useForm } from '@inertiajs/vue3';
import { ref, watch, computed } from 'vue';

interface Props {
    open: boolean;
    organizationSlug: string;
    member: {
        id: string;
        name: string;
        email?: string;
        avatar?: string;
        role: string;
    } | null;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    success: [];
}>();

// Permission definitions with codes that match the backend enum
interface PermissionItem {
    code: string;
    text: string;
    hasLink?: boolean;
}

// Organization Management permissions
const organizationPermissionDefs: PermissionItem[] = [
    { code: 'invite_members', text: 'Invite and remove organization members' },
    { code: 'assign_members_to_teams', text: 'Assign members to teams' },
    { code: 'create_teams', text: 'Create teams' },
    { code: 'edit_teams', text: 'Edit teams' },
    { code: 'delete_teams', text: 'Delete teams' },
    { code: 'invite_admins', text: 'Invite admins' },
    { code: 'remove_admins', text: 'Remove admins' },
];

// Event Management permissions
const eventPermissionDefs: PermissionItem[] = [
    { code: 'manage_event_collaborations', text: 'Accept and manage event collaboration invitations', hasLink: true },
    { code: 'assign_teams_to_events', text: 'Assign teams to events' },
    { code: 'configure_team_event_access', text: 'Configure event-level access for teams' },
    { code: 'export_analytics', text: 'Enable or disable analytics export for assigned events' },
];

// External Stakeholder Management permissions
const stakeholderPermissionDefs: PermissionItem[] = [
    { code: 'manage_external_stakeholders', text: 'Manage external stakeholders within accessible events (invite/remove/roles: speaker, sponsor, crew, exhibitor, visitor)' },
    { code: 'manage_shared_files', text: 'Manage shared files and communication with external stakeholders (within accessible events)' },
];

// Track selected permissions as a reactive set
const selectedPermissions = ref<Set<string>>(new Set());
const isLoading = ref(false);
const loadError = ref<string | null>(null);

// Form for submitting
const form = useForm({
    permissions: [] as string[],
});

// Load permissions when modal opens with a member
watch([() => props.open, () => props.member], async ([isOpen, member]) => {
    if (isOpen && member && member.role === 'admin') {
        await loadMemberPermissions();
    } else if (!isOpen) {
        selectedPermissions.value = new Set();
        loadError.value = null;
    }
}, { immediate: true });

const loadMemberPermissions = async () => {
    if (!props.member) return;

    isLoading.value = true;
    loadError.value = null;

    try {
        const response = await fetch(
            OrganizationController.getMemberPermissions.url(props.organizationSlug, props.member.id)
        );

        if (!response.ok) {
            throw new Error('Failed to load permissions');
        }

        const data = await response.json();

        // Set the selected permissions based on what's currently granted
        selectedPermissions.value = new Set(
            data.permissions
                .filter((p: { granted: boolean }) => p.granted)
                .map((p: { value: string }) => p.value)
        );
    } catch (error) {
        loadError.value = 'Failed to load permissions. Please try again.';
        console.error('Error loading permissions:', error);
    } finally {
        isLoading.value = false;
    }
};

const togglePermission = (code: string) => {
    if (selectedPermissions.value.has(code)) {
        selectedPermissions.value.delete(code);
    } else {
        selectedPermissions.value.add(code);
    }
    // Force reactivity update
    selectedPermissions.value = new Set(selectedPermissions.value);
};

const isPermissionSelected = (code: string): boolean => {
    return selectedPermissions.value.has(code);
};

const closeModal = () => {
    emit('update:open', false);
    form.reset();
    form.clearErrors();
    selectedPermissions.value = new Set();
};

const handleSubmit = () => {
    if (!props.member) return;

    // Update form permissions before submitting
    form.permissions = Array.from(selectedPermissions.value);

    form.put(
        OrganizationController.updateMemberPermissions.url(props.organizationSlug, props.member.id),
        {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                selectedPermissions.value = new Set();
                emit('update:open', false);
                emit('success');
            },
        }
    );
};

// Helper to get all permission codes in a category
const selectAllInCategory = (permissions: PermissionItem[]) => {
    permissions.forEach(p => selectedPermissions.value.add(p.code));
    selectedPermissions.value = new Set(selectedPermissions.value);
};

const deselectAllInCategory = (permissions: PermissionItem[]) => {
    permissions.forEach(p => selectedPermissions.value.delete(p.code));
    selectedPermissions.value = new Set(selectedPermissions.value);
};

const areAllSelectedInCategory = (permissions: PermissionItem[]): boolean => {
    return permissions.every(p => selectedPermissions.value.has(p.code));
};

const toggleCategory = (permissions: PermissionItem[]) => {
    if (areAllSelectedInCategory(permissions)) {
        deselectAllInCategory(permissions);
    } else {
        selectAllInCategory(permissions);
    }
};

const canEditPermissions = computed(() => {
    return props.member?.role === 'admin';
});
</script>

<template>
    <BaseModal
        :open="open"
        title="Edit Permissions"
        description="Manage admin permissions"
        size="5xl"
        :show-close="false"
        body-class="p-10"
        @update:open="emit('update:open', $event)"
    >
        <div class="flex flex-col gap-8">
            <!-- Modal Header -->
            <div class="text-center">
                <p class="text-lg font-light text-black">Manage admin permissions</p>
                <h2 class="text-[28px] font-medium text-black">Edit Permissions</h2>
            </div>

            <!-- Member Info -->
            <div v-if="member" class="flex items-center gap-4 rounded-lg bg-gray-50 p-4">
                <Avatar
                    :src="member.avatar"
                    :text="getInitials(member.name)"
                    class="h-12 w-12"
                />
                <div class="flex flex-col">
                    <span class="font-medium text-black">{{ member.name }}</span>
                    <span v-if="member.email" class="text-sm text-gray-500">{{ member.email }}</span>
                    <span class="text-xs uppercase text-primary">{{ member.role }}</span>
                </div>
            </div>

            <!-- Loading State -->
            <div v-if="isLoading" class="flex items-center justify-center py-12">
                <Icon icon="mdi:loading" class="h-8 w-8 animate-spin text-primary" />
                <span class="ml-2 text-gray-600">Loading permissions...</span>
            </div>

            <!-- Error State -->
            <div v-else-if="loadError" class="rounded-lg bg-red-50 p-4 text-center text-red-600">
                {{ loadError }}
                <button
                    type="button"
                    class="mt-2 text-sm underline hover:opacity-70"
                    @click="loadMemberPermissions"
                >
                    Try again
                </button>
            </div>

            <!-- Non-admin warning -->
            <div v-else-if="!canEditPermissions" class="rounded-lg bg-yellow-50 p-4 text-center text-yellow-700">
                Only admin permissions can be edited. Owners and co-owners have fixed permissions.
            </div>

            <!-- Permissions Form -->
            <form v-else class="flex flex-col gap-8" @submit.prevent="handleSubmit">
                <p class="text-base font-light text-black">
                    Select the permissions this admin should have.
                </p>

                <!-- Two Column Permissions Layout -->
                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <!-- Left Column -->
                    <div class="flex flex-col gap-5" style="max-width: 400px">
                        <!-- Organization Management Section -->
                        <div class="flex flex-col gap-2.5">
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-semibold text-black">Organization Management</h3>
                                <button
                                    type="button"
                                    class="text-xs text-primary underline hover:opacity-70"
                                    @click="toggleCategory(organizationPermissionDefs)"
                                >
                                    {{ areAllSelectedInCategory(organizationPermissionDefs) ? 'Deselect all' : 'Select all' }}
                                </button>
                            </div>
                            <div class="flex flex-col gap-2.5">
                                <Checkbox
                                    v-for="permission in organizationPermissionDefs"
                                    :key="permission.code"
                                    :model-value="isPermissionSelected(permission.code)"
                                    :label="permission.text"
                                    size="md"
                                    @update:model-value="togglePermission(permission.code)"
                                />
                            </div>
                        </div>

                        <!-- Event Management Section -->
                        <div class="flex flex-col gap-2.5">
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-semibold text-black">Event Management</h3>
                                <button
                                    type="button"
                                    class="text-xs text-primary underline hover:opacity-70"
                                    @click="toggleCategory(eventPermissionDefs)"
                                >
                                    {{ areAllSelectedInCategory(eventPermissionDefs) ? 'Deselect all' : 'Select all' }}
                                </button>
                            </div>
                            <div class="flex flex-col gap-2.5">
                                <Checkbox
                                    v-for="permission in eventPermissionDefs"
                                    :key="permission.code"
                                    :model-value="isPermissionSelected(permission.code)"
                                    size="md"
                                    @update:model-value="togglePermission(permission.code)"
                                >
                                    <template #label>
                                        <span class="text-sm font-light text-black">
                                            <template v-if="permission.hasLink">
                                                Accept and manage
                                                <span class="underline">event collaboration</span>
                                                invitations
                                            </template>
                                            <template v-else>{{ permission.text }}</template>
                                        </span>
                                    </template>
                                </Checkbox>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column -->
                    <div class="flex flex-col gap-5" style="max-width: 444px">
                        <!-- External Stakeholder Management Section -->
                        <div class="flex flex-col gap-2.5">
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-semibold text-black">External Stakeholder Management</h3>
                                <button
                                    type="button"
                                    class="text-xs text-primary underline hover:opacity-70"
                                    @click="toggleCategory(stakeholderPermissionDefs)"
                                >
                                    {{ areAllSelectedInCategory(stakeholderPermissionDefs) ? 'Deselect all' : 'Select all' }}
                                </button>
                            </div>
                            <div class="flex flex-col gap-2.5">
                                <Checkbox
                                    v-for="permission in stakeholderPermissionDefs"
                                    :key="permission.code"
                                    :model-value="isPermissionSelected(permission.code)"
                                    :label="permission.text"
                                    size="md"
                                    @update:model-value="togglePermission(permission.code)"
                                />
                            </div>
                        </div>

                        <!-- Module Access Section -->
                        <div class="flex flex-col gap-2.5">
                            <h3 class="text-lg font-semibold text-black">Module Access</h3>
                            <p class="text-sm font-light text-black">
                                Module access applies to teams. To edit content, add the admin to a team with edit access.
                            </p>
                        </div>

                        <!-- Selected Permissions Summary -->
                        <div class="mt-4 rounded-lg bg-gray-50 p-3">
                            <p class="text-sm text-gray-600">
                                <strong>{{ selectedPermissions.size }}</strong> permission{{ selectedPermissions.size !== 1 ? 's' : '' }} selected
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="flex items-center justify-between pt-4">
                    <Button type="button" variant="ghost" class="text-[#323232]" @click="closeModal">Cancel</Button>
                    <Button type="submit" variant="primary" class="bg-eventlink" :disabled="form.processing" :loading="form.processing">
                        {{ form.processing ? 'Saving...' : 'Save Changes' }}
                    </Button>
                </div>
            </form>

            <!-- Close button for non-editable state -->
            <div v-if="!canEditPermissions && !isLoading && !loadError" class="flex justify-end pt-4">
                <Button type="button" variant="ghost" class="text-[#323232]" @click="closeModal">Close</Button>
            </div>
        </div>
    </BaseModal>
</template>
