<script setup lang="ts">
import OrganizationController from '@/actions/App/Http/Controllers/OrganizationController';
import BaseModal from '@/components/ui/Modal/BaseModal.vue';
import Button from '@/components/ui/Button.vue';
import type { Auth } from '@/types';
import { Icon } from '@iconify/vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

interface SelectedEmail {
    email: string;
}

interface Props {
    open: boolean;
    organizationSlug: string;
    organizationName: string;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    success: [message: string];
}>();

// Get current user for self-invite prevention
const page = usePage<{ auth: Auth; flash?: { success?: string } }>();
const currentUser = computed(() => page.props.auth?.user);

const selectedEmails = ref<SelectedEmail[]>([]);
const emailInput = ref('');
const emailInputRef = ref<HTMLInputElement | null>(null);

const form = useForm({
    emails: [] as string[],
});

// Computed for error display accessibility
const hasErrors = computed(() => !!form.errors.emails || Object.keys(form.errors).some((k) => k.startsWith('emails.')));

// Get specific error message
const errorMessage = computed(() => {
    if (form.errors.emails) return form.errors.emails;
    // Check for indexed errors (emails.0, emails.1, etc.)
    const indexedError = Object.entries(form.errors).find(([k]) => k.startsWith('emails.'));
    return indexedError ? indexedError[1] : null;
});

const closeModal = () => {
    emit('update:open', false);
    selectedEmails.value = [];
    emailInput.value = '';
    form.reset();
    form.clearErrors();
};

const addNewEmail = () => {
    const email = emailInput.value.trim();
    if (!email) return;

    // Basic email validation
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) return;

    // Check if trying to add own email (self-invite prevention)
    if (currentUser.value && currentUser.value.email.toLowerCase() === email.toLowerCase()) {
        emailInput.value = '';
        return;
    }

    // Check if already added
    if (selectedEmails.value.some((e) => e.email.toLowerCase() === email.toLowerCase())) return;

    selectedEmails.value.push({ email });
    emailInput.value = '';
};

const handleKeyDown = (event: KeyboardEvent) => {
    if (event.key === 'Enter') {
        event.preventDefault();
        addNewEmail();
    }
    // Backspace on empty input removes last chip
    if (event.key === 'Backspace' && emailInput.value === '' && selectedEmails.value.length > 0) {
        removeEmail(selectedEmails.value.length - 1);
    }
};

const removeEmail = (index: number) => {
    selectedEmails.value.splice(index, 1);
};

const handleSubmit = () => {
    form.emails = selectedEmails.value.map((e) => e.email);

    form.post(OrganizationController.inviteMembers.url(props.organizationSlug), {
        preserveScroll: true,
        onSuccess: (response) => {
            selectedEmails.value = [];
            emailInput.value = '';
            form.reset();
            emit('update:open', false);
            // Pass the flash message to parent
            const flashMessage = (response.props as { flash?: { success?: string } }).flash?.success || 'Invitations sent successfully.';
            emit('success', flashMessage);
        },
    });
};

// Info panel items
const infoItems = [
    'Members join the organisation and can be assigned to teams',
    'New members receive an email invitation',
    'Invitations expire after 7 days',
];

// Reset state when modal opens
watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            selectedEmails.value = [];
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
        :title="`Invite Members to &quot;${organizationName}&quot;`"
        description="Invite people to join your organisation."
        size="3xl"
        :show-close="false"
        body-class="p-10"
        @update:open="emit('update:open', $event)"
    >
        <form class="flex flex-col gap-6" @submit.prevent="handleSubmit">
            <!-- Modal Header -->
            <div class="flex flex-col items-center gap-[5px] py-5 text-center">
                <p class="text-[18px] font-light text-black">Invite people to join your organisation.</p>
                <h2 class="text-[28px] font-medium text-black">Invite Members to "{{ organizationName }}"</h2>
            </div>

            <!-- Invite via Email Section -->
            <div class="flex flex-col gap-2">
                <label id="email-input-label" class="text-[18px] font-semibold text-black">Invite via Email</label>
                <div
                    class="flex min-h-[52px] flex-wrap gap-2 rounded-lg border border-[#d9d9d9] bg-white p-[10px]"
                    :class="{ 'border-red-500': hasErrors }"
                    role="listbox"
                    aria-label="Email addresses to invite"
                >
                    <!-- Selected Email Chips -->
                    <div
                        v-for="(item, index) in selectedEmails"
                        :key="item.email"
                        role="option"
                        :tabindex="0"
                        class="flex items-center gap-1 rounded-xl bg-[#f8f8f8] px-3 py-1 focus:outline-none focus:ring-2 focus:ring-primary"
                        @keydown.delete="removeEmail(index)"
                        @keydown.backspace="removeEmail(index)"
                    >
                        <span class="text-sm text-[#1b1d1f]">{{ item.email }}</span>
                        <span class="text-sm text-gray-500">(new)</span>
                        <button
                            type="button"
                            class="ml-1 flex h-4 w-4 items-center justify-center text-gray-400 hover:text-gray-600"
                            :aria-label="`Remove ${item.email}`"
                            @click="removeEmail(index)"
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
                    <span class="block text-xs text-red-500">{{ errorMessage }}</span>
                </div>
            </div>

            <!-- Info Panel -->
            <div class="rounded-[10px] bg-white p-[10px] shadow-[0px_5px_15px_0px_rgba(0,0,0,0.1)]">
                <h3 class="mb-2 text-[18px] font-semibold text-black">About member invitations</h3>
                <ul class="list-inside list-disc space-y-1 text-sm font-light leading-[18px] text-black">
                    <li v-for="(item, index) in infoItems" :key="index">{{ item }}</li>
                </ul>
            </div>

            <!-- Footer -->
            <div class="flex items-center justify-between pt-4">
                <Button type="button" variant="ghost" class="text-[18px] font-light text-[#323232]" @click="closeModal">
                    Cancel
                </Button>
                <Button
                    type="submit"
                    variant="primary"
                    :disabled="form.processing || selectedEmails.length === 0"
                    :loading="form.processing"
                    class="rounded-[10px] bg-eventlink px-5 py-[5px] text-[18px] font-medium text-white"
                >
                    {{ form.processing ? 'Sending...' : 'Send Invites' }}
                </Button>
            </div>
        </form>
    </BaseModal>
</template>
