<script setup lang="ts">
import OrganizationController from '@/actions/App/Http/Controllers/OrganizationController';
import BaseModal from '@/components/ui/Modal/BaseModal.vue';
import Button from '@/components/ui/Button.vue';
import Checkbox from '@/components/ui/Checkbox.vue';
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import { useForm } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';

interface Props {
    open: boolean;
    organizationSlug: string;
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

// Form with email and permissions
const form = useForm({
    email: '',
    permissions: [] as string[],
});

// Reset permissions when modal opens
watch(() => props.open, (isOpen) => {
    if (isOpen) {
        selectedPermissions.value = new Set();
    }
});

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
    // Update form permissions before submitting
    form.permissions = Array.from(selectedPermissions.value);

    form.post(OrganizationController.inviteAdmin.url(props.organizationSlug), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            selectedPermissions.value = new Set();
            emit('update:open', false);
            emit('success');
        },
    });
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
</script>

<template>
    <BaseModal
        :open="open"
        title="Invite Admin"
        description="Admins manage access and team setup."
        size="5xl"
        :show-close="false"
        body-class="p-10"
        @update:open="emit('update:open', $event)"
    >
        <form class="flex flex-col gap-8" @submit.prevent="handleSubmit">
            <!-- Modal Header -->
            <div class="text-center">
                <p class="text-lg font-light text-black">Admins manage access and team setup.</p>
                <h2 class="text-[28px] font-medium text-black">Invite Admin</h2>
            </div>

            <!-- Email Field -->
            <div class="flex flex-col gap-2">
                <Label for="admin-email" class="text-lg font-semibold text-black">Invite via Email</Label>
                <Input
                    id="admin-email"
                    v-model="form.email"
                    type="email"
                    placeholder="Enter email address"
                    size="md"
                    variant="outline"
                    :error="!!form.errors.email"
                />
                <span v-if="form.errors.email" class="text-xs text-red-500">{{ form.errors.email }}</span>
                <p class="text-base font-light text-black">
                    Admins cannot manage organization ownership, billing, or module configurations.
                    <strong>Select the permissions you want to grant below.</strong>
                </p>
            </div>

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
                <Button type="submit" variant="primary" class="bg-eventlink" :disabled="form.processing || !form.email" :loading="form.processing">
                    {{ form.processing ? 'Sending...' : 'Send Invitation' }}
                </Button>
            </div>
        </form>
    </BaseModal>
</template>
