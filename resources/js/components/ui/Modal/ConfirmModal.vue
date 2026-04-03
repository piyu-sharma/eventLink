<script setup lang="ts">
import { cn } from '@/lib/utils';
import Button from '@/components/ui/Button.vue';
import BaseModal from './BaseModal.vue';
import { Icon } from '@iconify/vue';
import type { ClassValue } from 'clsx';
import { computed } from 'vue';

/**
 * Confirmation modal variant types
 * - danger: Red styling for destructive actions (delete, remove)
 * - warning: Yellow/amber styling for cautionary confirmations
 * - info: Blue styling for informational confirmations
 */
type ConfirmVariant = 'danger' | 'warning' | 'info';

/**
 * Props interface for the ConfirmModal component
 */
interface Props {
    /** Controls the open/closed state of the modal */
    open: boolean;
    /** Modal title displayed in the header area */
    title: string;
    /** Confirmation message/description */
    message?: string;
    /** Visual variant determining the icon and button colors */
    variant?: ConfirmVariant;
    /** Custom icon to display (defaults based on variant) */
    icon?: string;
    /** Text for the cancel button */
    cancelText?: string;
    /** Text for the confirm button */
    confirmText?: string;
    /** Whether the confirmation action is in progress */
    loading?: boolean;
    /** Whether to prevent closing while action is in progress */
    preventCloseWhileLoading?: boolean;
    /** Content for an optional warning box */
    warningContent?: string;
    /** Warning box title (defaults to "Warning") */
    warningTitle?: string;
    /** Size of the modal */
    size?: 'sm' | 'md' | 'lg';
    /** Custom class for the modal content wrapper */
    contentClass?: ClassValue;
}

const props = withDefaults(defineProps<Props>(), {
    variant: 'danger',
    cancelText: 'Cancel',
    confirmText: 'Confirm',
    loading: false,
    preventCloseWhileLoading: true,
    size: 'md',
});

const emit = defineEmits<{
    /** Emitted when the modal open state changes */
    'update:open': [value: boolean];
    /** Emitted when the user confirms the action */
    confirm: [];
    /** Emitted when the user cancels/closes the modal */
    cancel: [];
}>();

/**
 * Default icons for each variant
 */
const defaultIcons: Record<ConfirmVariant, string> = {
    danger: 'heroicons:exclamation-triangle-20-solid',
    warning: 'heroicons:exclamation-triangle-20-solid',
    info: 'heroicons:information-circle-20-solid',
};

/**
 * Icon and warning box color styles for each variant
 */
const variantStyles: Record<ConfirmVariant, {
    iconBg: string;
    iconColor: string;
    warningBorder: string;
    warningBg: string;
    warningIconColor: string;
    warningTextColor: string;
    buttonClass: string;
}> = {
    danger: {
        iconBg: 'bg-red-100',
        iconColor: 'text-red-600',
        warningBorder: 'border-red-200',
        warningBg: 'bg-red-50',
        warningIconColor: 'text-red-600',
        warningTextColor: 'text-red-700',
        buttonClass: 'bg-red-600 text-white hover:bg-red-700 hover:brightness-100 focus-visible:ring-red-600',
    },
    warning: {
        iconBg: 'bg-amber-100',
        iconColor: 'text-amber-600',
        warningBorder: 'border-amber-200',
        warningBg: 'bg-amber-50',
        warningIconColor: 'text-amber-600',
        warningTextColor: 'text-amber-700',
        buttonClass: 'bg-amber-600 text-white hover:bg-amber-700 hover:brightness-100 focus-visible:ring-amber-600',
    },
    info: {
        iconBg: 'bg-blue-100',
        iconColor: 'text-blue-600',
        warningBorder: 'border-blue-200',
        warningBg: 'bg-blue-50',
        warningIconColor: 'text-blue-600',
        warningTextColor: 'text-blue-700',
        buttonClass: 'bg-blue-600 text-white hover:bg-blue-700 hover:brightness-100 focus-visible:ring-blue-600',
    },
};

/**
 * Computed icon to display
 */
const displayIcon = computed(() => props.icon || defaultIcons[props.variant]);

/**
 * Computed variant styling
 */
const styles = computed(() => variantStyles[props.variant]);

/**
 * Whether the modal should prevent closing
 */
const preventClose = computed(() => props.loading && props.preventCloseWhileLoading);

/**
 * Handle modal close
 */
const handleClose = () => {
    if (preventClose.value) return;
    emit('update:open', false);
    emit('cancel');
};

/**
 * Handle modal open state change
 */
const handleOpenChange = (value: boolean) => {
    emit('update:open', value);
    if (!value) {
        emit('cancel');
    }
};

/**
 * Handle cancel button click
 */
const handleCancel = () => {
    if (preventClose.value) return;
    emit('update:open', false);
    emit('cancel');
};

/**
 * Handle confirm button click
 */
const handleConfirm = () => {
    emit('confirm');
};
</script>

<template>
    <BaseModal
        :open="open"
        :size="size"
        :show-close="false"
        :prevent-close="preventClose"
        :content-class="contentClass"
        body-class="p-0"
        @update:open="handleOpenChange"
        @close="handleClose"
    >
        <div class="flex flex-col gap-6 p-10">
            <!-- Icon -->
            <div
                :class="cn(
                    'mx-auto flex h-12 w-12 items-center justify-center rounded-full',
                    styles.iconBg
                )"
            >
                <Icon
                    :icon="displayIcon"
                    :class="cn('h-6 w-6', styles.iconColor)"
                    aria-hidden="true"
                />
            </div>

            <!-- Header -->
            <div class="text-center">
                <h2 class="text-xl font-semibold text-gray-900">
                    {{ title }}
                </h2>
                <p
                    v-if="message || $slots.message"
                    class="mt-2 text-sm text-gray-500"
                >
                    <slot name="message">{{ message }}</slot>
                </p>
            </div>

            <!-- Warning Box (optional) -->
            <div
                v-if="warningContent || $slots.warning"
                :class="cn(
                    'rounded-lg border p-4',
                    styles.warningBorder,
                    styles.warningBg
                )"
            >
                <div class="flex items-start gap-3">
                    <Icon
                        icon="heroicons:exclamation-circle-20-solid"
                        :class="cn('mt-0.5 h-5 w-5 flex-shrink-0', styles.warningIconColor)"
                        aria-hidden="true"
                    />
                    <div :class="cn('text-sm', styles.warningTextColor)">
                        <p class="font-medium">{{ warningTitle || 'Warning' }}</p>
                        <slot name="warning">
                            <p>{{ warningContent }}</p>
                        </slot>
                    </div>
                </div>
            </div>

            <!-- Custom content slot -->
            <slot />

            <!-- Footer -->
            <div class="flex items-center justify-end gap-3">
                <Button
                    type="button"
                    variant="ghost"
                    class="text-gray-700 hover:text-gray-900"
                    :disabled="loading"
                    @click="handleCancel"
                >
                    {{ cancelText }}
                </Button>
                <Button
                    type="button"
                    variant="primary"
                    :class="styles.buttonClass"
                    :loading="loading"
                    :disabled="loading"
                    @click="handleConfirm"
                >
                    {{ confirmText }}
                </Button>
            </div>
        </div>
    </BaseModal>
</template>
