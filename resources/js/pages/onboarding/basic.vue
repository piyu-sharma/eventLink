<script setup lang="ts">
import AvatarUploader from '@/components/shared/forms/AvatarUploader.vue';
import DotPagination from '@/components/shared/forms/DotPagination.vue';
import Button from '@/components/ui/Button.vue';
import ConsentCheckbox from '@/components/ui/ConsentCheckbox.vue';
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Icon } from '@iconify/vue';
import { router, useForm } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    linkedinData?: {
        full_name?: string;
        email?: string;
        avatar?: string | null;
    };
    googleData?: {
        full_name?: string;
        email?: string;
        avatar?: string | null;
    };
    userData?: {
        full_name?: string;
        nick_name?: string;
        id_name?: string;
        email?: string;
        avatar?: string | null;
        data_consent?: boolean;
        marketing_consent?: boolean;
    };
    existingContactChannels?: Array<{
        type: string;
        value: string;
    }>;
}>();

interface ContactChannel {
    id: string;
    type: string;
    value: string;
    error?: string;
}

let channelIdCounter = 0;
const generateChannelId = () => `channel-${++channelIdCounter}`;

const initializeContactChannels = (): ContactChannel[] => {
    if (props.existingContactChannels && props.existingContactChannels.length > 0) {
        return props.existingContactChannels.map((ch) => ({
            id: generateChannelId(),
            type: ch.type,
            value: ch.value,
        }));
    }

    // Prioritize Google data if available, then LinkedIn
    const oauthData = props.googleData || props.linkedinData;

    return [
        { id: generateChannelId(), type: 'Email', value: oauthData?.email ?? '' },
        { id: generateChannelId(), type: 'Phone', value: '' },
    ];
};

const form = useForm({
    full_name: props.userData?.full_name ?? props.googleData?.full_name ?? props.linkedinData?.full_name ?? '',
    nick_name: props.userData?.nick_name ?? '',
    id_name: props.userData?.id_name ?? '',
    contact_channels: initializeContactChannels(),
    data_consent: props.userData?.data_consent ?? false,
    marketing_consent: props.userData?.marketing_consent ?? false,
});

// Avatar state
const currentAvatar = ref<string | null>(props.userData?.avatar ?? props.googleData?.avatar ?? props.linkedinData?.avatar ?? null);

// Computed fallback initials for avatar
const avatarFallback = computed(() => {
    const name = form.full_name || props.userData?.full_name || '';
    return name
        .split(' ')
        .map((n) => n[0])
        .filter(Boolean)
        .join('')
        .toUpperCase()
        .slice(0, 2);
});

const handleAvatarError = (error: string) => {
    console.error('Avatar upload failed:', error);
};

const missingChannelsError = ref<string>('');

// ID Name availability check state
const idNameStatus = ref<'idle' | 'checking' | 'available' | 'taken' | 'invalid'>('idle');
const idNameFormatError = ref<string>('');

// Validate ID name format: only letters, numbers, and underscores
const isValidIdNameFormat = (idName: string): boolean => {
    return /^[a-zA-Z0-9_]+$/.test(idName);
};

// Debounced function to check ID name availability
const checkIdNameAvailability = useDebounceFn(async (idName: string) => {
    if (!idName || idName.length < 2) {
        idNameStatus.value = 'idle';
        idNameFormatError.value = '';
        return;
    }

    // Check format first
    if (!isValidIdNameFormat(idName)) {
        idNameStatus.value = 'invalid';
        idNameFormatError.value = 'Only letters, numbers, and underscores allowed';
        return;
    }

    idNameFormatError.value = '';
    idNameStatus.value = 'checking';

    try {
        const response = await fetch('/onboarding/check-id-name', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
            },
            body: JSON.stringify({ id_name: idName }),
        });

        const data = await response.json();

        if (data.invalid_format) {
            idNameStatus.value = 'invalid';
            idNameFormatError.value = data.message;
        } else {
            idNameStatus.value = data.available ? 'available' : 'taken';
        }
    } catch {
        idNameStatus.value = 'idle';
    }
}, 300);

// Watch for ID name changes
watch(
    () => form.id_name,
    (newValue) => {
        if (newValue) {
            checkIdNameAvailability(newValue);
        } else {
            idNameStatus.value = 'idle';
            idNameFormatError.value = '';
        }
    },
);

const channelOptions = ['Linkedin', 'Email', 'Phone', 'X (Twitter)', 'YouTube', 'Facebook'];

const getPlaceholder = (type: string): string => {
    const placeholders: Record<string, string> = {
        Linkedin: 'LinkedIn URL',
        Email: 'Email address',
        Phone: 'Phone number',
        'X (Twitter)': 'X (Twitter) URL',
        YouTube: 'YouTube URL',
        Facebook: 'Facebook URL',
    };
    return placeholders[type] || 'Enter value';
};

const getAvailableOptions = (currentType: string): string[] => {
    const usedTypes = form.contact_channels.map((ch) => ch.type).filter((t) => t !== currentType);
    return channelOptions.filter((option) => !usedTypes.includes(option));
};

const canAddChannel = computed(() => {
    return form.contact_channels.length < channelOptions.length;
});

const validateChannel = (channel: ContactChannel): void => {
    const value = channel.value.trim();

    if ((channel.type === 'Email' || channel.type === 'Phone') && !value) {
        channel.error = `${channel.type} is required`;
        return;
    }

    if (!value) {
        channel.error = undefined;
        return;
    }

    switch (channel.type) {
        case 'Email':
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            channel.error = !emailRegex.test(value) ? 'Please enter a valid email address' : undefined;
            break;
        case 'Phone':
            const phoneRegex = /^[\d\s\-\+\(\)]+$/;
            channel.error = !phoneRegex.test(value) ? 'Please enter a valid phone number' : undefined;
            break;
        case 'Linkedin':
            channel.error = !value.includes('linkedin.com') ? 'Please enter a valid LinkedIn URL' : undefined;
            break;
        case 'X (Twitter)':
            channel.error = !(value.includes('x.com') || value.includes('twitter.com')) ? 'Please enter a valid X (Twitter) URL' : undefined;
            break;
        case 'YouTube':
            channel.error = !value.includes('youtube.com') ? 'Please enter a valid YouTube URL' : undefined;
            break;
        case 'Facebook':
            channel.error = !value.includes('facebook.com') ? 'Please enter a valid Facebook URL' : undefined;
            break;
    }
};

const addChannel = () => {
    if (canAddChannel.value) {
        form.contact_channels.push({ id: generateChannelId(), type: '', value: '' });
    }
};

const removeChannel = (channelId: string) => {
    const index = form.contact_channels.findIndex((ch) => ch.id === channelId);
    if (index !== -1) {
        form.contact_channels.splice(index, 1);
    }
};

const handleBack = () => {
    router.visit('/login');
};

const handleContinue = () => {
    // Prevent submission if ID name is taken or invalid
    if (idNameStatus.value === 'taken' || idNameStatus.value === 'invalid') {
        return;
    }

    form.contact_channels.forEach((channel) => validateChannel(channel));

    const hasErrors = form.contact_channels.some((channel) => channel.error);
    const hasEmail = form.contact_channels.some((channel) => channel.type === 'Email');
    const hasPhone = form.contact_channels.some((channel) => channel.type === 'Phone');

    if (!hasEmail || !hasPhone) {
        if (!hasEmail && !hasPhone) {
            missingChannelsError.value = 'Both Email and Phone channels are required';
        } else if (!hasEmail) {
            missingChannelsError.value = 'Email channel is required';
        } else {
            missingChannelsError.value = 'Phone channel is required';
        }
        return;
    }

    missingChannelsError.value = '';

    if (hasErrors) {
        return;
    }

    const filledChannels = form.contact_channels.filter((channel) => {
        if (channel.type === 'Email' || channel.type === 'Phone') {
            return true;
        }

        return channel.value.trim() && channel.type;
    });

    form.transform((data) => ({
        ...data,
        contact_channels: filledChannels,
    })).post('/onboarding', {
        preserveScroll: true,
    });
};
</script>

<template>
    <AuthLayout>
        <Transition
            appear
            enter-active-class="transition ease-out duration-300"
            enter-from-class="opacity-0 scale-[0.98]"
            enter-to-class="opacity-100 scale-100"
        >
            <div
                class="flex min-h-[680px] flex-col gap-4 rounded-[20px] bg-white p-4 shadow-lg md:w-[1020px] md:max-w-[1020px] md:gap-6 md:p-8"
            >
                <!-- Dot Pagination -->
                <DotPagination :current-step="1" :total-steps="3" />

                <!-- Header -->
                <div class="mt-8 text-center md:mt-10">
                    <p class="text-sm font-light text-black md:text-[18px]">Data imported from connected SSO.</p>
                    <h2 class="text-xl font-semibold text-black md:text-[28px]">Check your information</h2>
                </div>

                <!-- Avatar, Consents, and Form -->
                <div class="flex flex-1 flex-col items-center justify-center gap-6 md:flex-row md:items-center md:gap-[20px] md:px-26">
                    <!-- Left Column: Avatar and Consents -->
                    <div class="flex w-[350px] flex-col items-center gap-10">
                        <!-- Avatar -->
                        <AvatarUploader
                            v-model="currentAvatar"
                            :fallback-text="avatarFallback"
                            size="lg"
                            upload-endpoint="/onboarding/avatar"
                            @upload-error="handleAvatarError"
                        />

                        <!-- Consent Checkboxes -->
                        <div class="flex w-full flex-col gap-[10px]">
                            <ConsentCheckbox v-model="form.data_consent" :error="form.errors.data_consent">
                                I consent to the collection of my personal data for the purpose of providing the service and allow EventLink to
                                customize my usage experience. I understand this data may be used to improve the app and for security purposes.
                            </ConsentCheckbox>

                            <ConsentCheckbox v-model="form.marketing_consent">
                                I would like to receive updates and promotional emails from EventLink and its related parties.
                            </ConsentCheckbox>
                        </div>
                    </div>

                    <!-- Right Column: Form Fields -->
                    <div class="flex w-full flex-col gap-[10px] md:flex-1">
                        <!-- Full Name -->
                        <div class="flex flex-col space-y-[5px]">
                            <Label for="fullName" class="text-lg font-medium md:text-[18px]">Full Name <span class="text-red-500">*</span></Label>
                            <Input v-model="form.full_name" placeholder="Enter your full name" size="md" />
                            <span v-if="form.errors.full_name" class="text-xs text-danger">{{ form.errors.full_name }}</span>
                        </div>

                        <!-- Nick Name -->
                        <div class="flex flex-col space-y-[5px]">
                            <Label for="nickName" class="text-lg font-medium md:text-[18px]">Nick Name</Label>
                            <Input v-model="form.nick_name" placeholder="Enter your nickname" size="md" />
                        </div>

                        <!-- ID Name -->
                        <div class="flex flex-col space-y-[5px]">
                            <Label for="idName" class="text-lg font-medium md:text-[18px]"> ID Name <span class="text-red-500">*</span> </Label>
                            <Input v-model="form.id_name" placeholder="Choose a short ID, i.e. janedoe25" size="md">
                                <template #trailing>
                                    <Icon
                                        v-if="idNameStatus === 'checking'"
                                        icon="mdi:loading"
                                        class="animate-spin text-gray-400"
                                        width="18"
                                        height="18"
                                    />
                                    <Icon
                                        v-else-if="idNameStatus === 'available'"
                                        icon="material-symbols:check-circle"
                                        class="text-green-500"
                                        width="18"
                                        height="18"
                                    />
                                    <Icon
                                        v-else-if="idNameStatus === 'taken' || idNameStatus === 'invalid'"
                                        icon="material-symbols:cancel"
                                        class="text-red-500"
                                        width="18"
                                        height="18"
                                    />
                                </template>
                            </Input>
                            <span v-if="idNameStatus === 'taken'" class="text-xs text-danger"> This ID name is already taken </span>
                            <span v-if="idNameStatus === 'invalid'" class="text-xs text-danger">
                                {{ idNameFormatError }}
                            </span>
                            <span v-if="form.errors.id_name" class="text-xs text-danger">{{ form.errors.id_name }}</span>
                        </div>

                        <!-- Contact Channels -->
                        <div class="flex flex-col space-y-[5px]">
                            <Label class="block text-lg font-medium md:text-[18px]">Contact Channels <span class="text-red-500">*</span></Label>
                            <div class="flex flex-col gap-[10px]">
                                <div v-for="channel in form.contact_channels" :key="channel.id" class="flex flex-col gap-1">
                                    <div class="flex items-center gap-[5px]">
                                        <div class="flex flex-1 flex-col">
                                            <Input
                                                v-model="channel.value"
                                                :placeholder="getPlaceholder(channel.type)"
                                                class="flex-1"
                                                size="md"
                                                @blur="validateChannel(channel)"
                                            />
                                            <span v-if="channel.error" class="mt-1 text-xs text-danger">{{ channel.error }}</span>
                                        </div>
                                        <USelect
                                            v-model="channel.type"
                                            placeholder="Choose"
                                            :leading="true"
                                            :trailing="false"
                                            variant="none"
                                            trailingIcon=""
                                            :items="getAvailableOptions(channel.type)"
                                            :highlight="false"
                                            :ui="{
                                                base: `bg-primary rounded-lg gap-1 min-w-[120px]`,
                                                placeholder: `text-white`,
                                                content: `bg-primary`,
                                                item: `text-white cursor-pointer`,
                                                value: `text-white`,
                                            }"
                                            @change="validateChannel(channel)"
                                        >
                                            <template #leading>
                                                <Icon icon="material-symbols:arrow-drop-down-circle" color="white" width="16px" height="16px" />
                                            </template>
                                        </USelect>
                                        <button
                                            v-if="channel.type !== 'Email' && channel.type !== 'Phone'"
                                            type="button"
                                            class="cursor-pointer rounded bg-danger p-0.5 transition-all duration-200 hover:scale-110"
                                            @click="removeChannel(channel.id)"
                                        >
                                            <Icon icon="material-symbols:close-rounded" color="white" />
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="flex justify-end">
                                <button
                                    type="button"
                                    class="cursor-pointer rounded bg-accent p-0.5 transition-all duration-200 hover:scale-110 disabled:cursor-not-allowed disabled:opacity-50"
                                    :disabled="!canAddChannel"
                                    @click="addChannel"
                                >
                                    <Icon icon="material-symbols:add-2-rounded" color="white" />
                                </button>
                            </div>
                            <span v-if="missingChannelsError" class="text-xs text-danger">{{ missingChannelsError }}</span>
                        </div>
                    </div>
                </div>

                <!-- Navigation Buttons -->
                <div class="flex items-center justify-between">
                    <Button variant="ghost" size="lg" class="text-[#323232]" @click="handleBack">Back</Button>
                    <Button
                        variant="primary"
                        size="lg"
                        class="bg-accent text-gray-900"
                        :loading="form.processing"
                        :disabled="form.processing || !form.data_consent"
                        @click="handleContinue"
                    >
                        Continue
                    </Button>
                </div>
            </div>
        </Transition>
    </AuthLayout>
</template>
