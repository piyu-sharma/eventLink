<script setup lang="ts">
import OrganizationController from '@/actions/App/Http/Controllers/OrganizationController';
import BaseModal from '@/components/ui/Modal/BaseModal.vue';
import Button from '@/components/ui/Button.vue';
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import { Icon } from '@iconify/vue';
import { useForm } from '@inertiajs/vue3';

interface Props {
    open: boolean;
    organizationSlug: string;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    success: [];
}>();

const form = useForm({
    email: '',
});

const closeModal = () => {
    emit('update:open', false);
    form.reset();
    form.clearErrors();
};

const handleSubmit = () => {
    form.post(OrganizationController.inviteCoOwner.url(props.organizationSlug), {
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
        title="Invite Co-Owner"
        description="Co-Owners have near-full control over this organization."
        size="5xl"
        :show-close="false"
        body-class="p-10"
        @update:open="emit('update:open', $event)"
    >
        <form class="flex flex-col gap-10" @submit.prevent="handleSubmit">
            <!-- Modal Header -->
            <div class="text-center">
                <p class="text-base font-light text-black">Co-Owners have near-full control over this organization.</p>
                <h2 class="text-2xl font-semibold text-black">Invite Co-Owner</h2>
            </div>

            <!-- Email Field (Full Width) -->
            <div class="flex flex-col space-y-2">
                <Label for="email" class="text-lg font-semibold text-black">Invite via Email</Label>
                <Input
                    id="email"
                    v-model="form.email"
                    type="email"
                    placeholder="Enter email address"
                    size="md"
                    variant="outline"
                    :error="!!form.errors.email"
                />
                <span v-if="form.errors.email" class="text-xs text-red-500">{{ form.errors.email }}</span>
            </div>

            <!-- Two Column Permissions Layout -->
            <div class="grid grid-cols-1 gap-10 md:grid-cols-2">
                <!-- Left Column: What Co-Owners Can Do -->
                <div class="flex flex-col gap-4">
                    <p class="text-sm font-light text-black">
                        The invited user will gain Co-Owner access across your entire organization, including all current and future events.
                        They will be able to:
                    </p>
                    <ul class="list-disc space-y-1 pl-5 text-sm font-light text-black">
                        <li>Manage organization settings and teams</li>
                        <li>Create, edit, and delete events</li>
                        <li>Configure modules and manage content across events (excluding global system defaults)</li>
                        <li>Accept and manage event collaboration invitations</li>
                        <li>Invite and remove Admins and Members</li>
                        <li>View billing details and invoices (read-only; cannot modify plans, payment methods, or ownership)</li>
                    </ul>
                </div>

                <!-- Right Column: What Co-Owners Cannot Do -->
                <div class="flex flex-col gap-4">
                    <p class="text-sm font-normal text-black">Co-Owners cannot:</p>
                    <ul class="list-disc space-y-1 pl-5 text-sm font-light text-black">
                        <li>Delete the organization</li>
                        <li>Create or remove other Co-Owners unless permitted by the Primary Owner</li>
                        <li>Transfer Primary Ownership</li>
                        <li>Remove or demote the Primary Owner</li>
                        <li>Change subscription plans or billing owner</li>
                    </ul>

                    <!-- Warning Message (Inline) -->
                    <div class="mt-2 flex items-start gap-2">
                        <Icon icon="mdi:alert" class="mt-0.5 h-[22px] w-[22px] shrink-0 text-amber-500" />
                        <p class="text-sm font-light text-black">
                            Co-Owners have significant control over this organization. Invite only someone you fully trust.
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
