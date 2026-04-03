<script setup lang="ts">
import OrganizationController from '@/actions/App/Http/Controllers/OrganizationController';
import BaseModal from '@/components/ui/Modal/BaseModal.vue';
import Button from '@/components/ui/Button.vue';
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import Select from '@/components/ui/Select.vue';
import { Icon } from '@iconify/vue';
import { useForm, usePage } from '@inertiajs/vue3';

interface Props {
    open: boolean;
}

defineProps<Props>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    success: [];
}>();

const page = usePage();

const organizationTypes = [
    { label: 'Company', value: 'company' },
    { label: 'Non-profit', value: 'non-profit' },
    { label: 'Educational', value: 'educational' },
    { label: 'Government', value: 'government' },
    { label: 'Other', value: 'other' },
];

const form = useForm({
    name: '',
    organization_type: '',
});

const closeModal = () => {
    emit('update:open', false);
    form.reset();
    form.clearErrors();
};

const handleSubmit = () => {
    form.post(OrganizationController.store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            emit('update:open', false);
            emit('success');
        },
    });
};
</script>

<template>
    <BaseModal
        :open="open"
        title="Create a new Organization"
        description="Set up your organization to create events"
        size="4xl"
        :show-close="false"
        body-class="p-10"
        @update:open="emit('update:open', $event)"
    >
        <form class="flex flex-col gap-8" @submit.prevent="handleSubmit">
            <!-- Modal Header -->
            <div class="text-center">
                <p class="text-base font-light text-black">Set up your organization to create events</p>
                <h2 class="text-2xl font-semibold text-black">Create a new Organization</h2>
            </div>

            <!-- Two Column Layout -->
            <div class="grid grid-cols-1 gap-12 md:grid-cols-2">
                <!-- Left Column: Form Fields -->
                <div class="flex flex-col gap-6">
                    <!-- Organization Name -->
                    <div class="flex flex-col space-y-2">
                        <Label for="name" class="text-lg font-semibold text-black">Organization Name</Label>
                        <Input v-model="form.name" placeholder="" size="md" variant="outline" />
                        <span v-if="form.errors.name" class="text-xs text-red-500">{{ form.errors.name }}</span>
                    </div>

                    <!-- Organization Type -->
                    <div class="flex flex-col space-y-2">
                        <Label for="organization_type" class="text-lg font-semibold text-black">Organization Type</Label>
                        <Select v-model="form.organization_type" placeholder="" :items="organizationTypes" value-key="value" label-key="label" />
                        <span v-if="form.errors.organization_type" class="text-xs text-red-500">{{ form.errors.organization_type }}</span>
                    </div>

                    <!-- Primary Owner (auto-assigned) -->
                    <div class="flex flex-col space-y-2">
                        <Label class="text-lg font-semibold text-black">Primary Owner (auto-assigned)</Label>
                        <div class="relative">
                            <input
                                type="text"
                                :value="(page.props.auth as any)?.user?.email || ''"
                                disabled
                                class="w-full rounded-lg bg-[#D9D9D9] px-4 py-2.5 pr-10 text-sm text-gray-600"
                            />
                            <Icon icon="heroicons:lock-closed-solid" class="absolute top-1/2 right-3 h-5 w-5 -translate-y-1/2 text-gray-400" />
                        </div>
                    </div>
                </div>

                <!-- Right Column: Info Panel -->
                <div class="flex flex-col gap-4">
                    <div>
                        <p class="text-sm text-black">
                            <span class="font-semibold">You will be the Primary Owner of this organization.</span>
                            As the Primary Owner, you will:
                        </p>
                    </div>

                    <ul class="list-disc space-y-1 pl-5 text-sm text-black">
                        <li>Manage billing and subscription for this organization</li>
                        <li>Manage organization settings, teams, and events</li>
                        <li>Invite Co-Owners, Admins, and Members</li>
                        <li>Transfer Primary Ownership before leaving the organization</li>
                    </ul>

                    <p class="text-sm text-black">You can transfer Primary Ownership later in Organization Settings.</p>

                    <!-- Warning -->
                    <div class="flex items-start gap-2">
                        <Icon icon="heroicons:exclamation-triangle" class="mt-0.5 h-5 w-5 flex-shrink-0" />
                        <p class="text-sm">Deleting this organization will permanently remove all events and data under it.</p>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="flex items-center justify-between pt-4">
                <Button type="button" variant="ghost" size="md" class="text-[#323232]" @click="closeModal">Cancel</Button>
                <Button
                    type="submit"
                    variant="primary"
                    size="md"
                    class="bg-eventlink"
                    :disabled="form.processing || !form.name || !form.organization_type"
                    :loading="form.processing"
                >
                    Create Organization
                </Button>
            </div>
        </form>
    </BaseModal>
</template>
