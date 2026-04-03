<script setup lang="ts">
import { cn } from '@/lib/utils';
import Button from '@/components/ui/Button.vue';
import BaseModal from './BaseModal.vue';
import type { ClassValue } from 'clsx';
import { computed, watch, ref } from 'vue';
import type { InertiaForm } from '@inertiajs/vue3';

/**
 * Modal size variants (inherits from BaseModal)
 */
type ModalSize = 'sm' | 'md' | 'lg' | 'xl' | '2xl' | '4xl' | 'full';

/**
 * Props interface for the FormModal component
 */
interface Props {
    /** Controls the open/closed state of the modal */
    open: boolean;
    /** Modal title displayed in the header */
    title: string;
    /** Optional description displayed below the title */
    description?: string;
    /** Size variant of the modal */
    size?: ModalSize;
    /** Text for the cancel button */
    cancelText?: string;
    /** Text for the submit button */
    submitText?: string;
    /** Text to display when form is submitting */
    submittingText?: string;
    /** Whether the form is currently submitting (for external control) */
    loading?: boolean;
    /** Inertia form object for automatic loading state and error handling */
    form?: InertiaForm<Record<string, unknown>>;
    /** Whether to prevent closing while form is submitting */
    preventCloseWhileLoading?: boolean;
    /** Whether to reset the form when modal closes */
    resetOnClose?: boolean;
    /** Whether the submit button should be disabled */
    submitDisabled?: boolean;
    /** Whether to show the cancel button */
    showCancel?: boolean;
    /** Custom class for the modal content wrapper */
    contentClass?: ClassValue;
    /** Custom class for the modal header */
    headerClass?: ClassValue;
    /** Custom class for the modal body */
    bodyClass?: ClassValue;
    /** Custom class for the modal footer */
    footerClass?: ClassValue;
    /** Custom class for the form element */
    formClass?: ClassValue;
}

const props = withDefaults(defineProps<Props>(), {
    size: 'lg',
    cancelText: 'Cancel',
    submitText: 'Submit',
    loading: false,
    preventCloseWhileLoading: true,
    resetOnClose: true,
    submitDisabled: false,
    showCancel: true,
});

const emit = defineEmits<{
    /** Emitted when the modal open state changes */
    'update:open': [value: boolean];
    /** Emitted when the form is submitted */
    submit: [];
    /** Emitted when the user cancels/closes the modal */
    cancel: [];
    /** Emitted when the modal closes (after form reset if enabled) */
    close: [];
}>();

/**
 * Internal ref for tracking form submission state
 */
const internalSubmitting = ref(false);

/**
 * Computed loading state - uses Inertia form.processing if available,
 * falls back to loading prop, then internal state
 */
const isLoading = computed(() => {
    if (props.form) {
        return props.form.processing;
    }
    return props.loading || internalSubmitting.value;
});

/**
 * Computed display text for submit button
 */
const submitButtonText = computed(() => {
    if (isLoading.value && props.submittingText) {
        return props.submittingText;
    }
    return props.submitText;
});

/**
 * Whether the modal should prevent closing
 */
const preventClose = computed(() => isLoading.value && props.preventCloseWhileLoading);

/**
 * Whether the submit button should be disabled
 */
const isSubmitDisabled = computed(() => {
    return props.submitDisabled || isLoading.value;
});

/**
 * Handle modal close
 */
const handleClose = () => {
    if (preventClose.value) return;

    if (props.resetOnClose && props.form) {
        props.form.reset();
        props.form.clearErrors();
    }

    emit('update:open', false);
    emit('close');
};

/**
 * Handle modal open state change from BaseModal
 */
const handleOpenChange = (value: boolean) => {
    if (!value && preventClose.value) return;

    emit('update:open', value);

    if (!value) {
        if (props.resetOnClose && props.form) {
            props.form.reset();
            props.form.clearErrors();
        }
        emit('close');
    }
};

/**
 * Handle cancel button click
 */
const handleCancel = () => {
    if (preventClose.value) return;

    if (props.resetOnClose && props.form) {
        props.form.reset();
        props.form.clearErrors();
    }

    emit('update:open', false);
    emit('cancel');
};

/**
 * Handle form submission
 */
const handleSubmit = () => {
    internalSubmitting.value = true;
    emit('submit');

    // Reset internal submitting state after a short delay
    // (in case external handlers don't manage this)
    setTimeout(() => {
        internalSubmitting.value = false;
    }, 100);
};

/**
 * Watch for modal closing to handle cleanup
 */
watch(() => props.open, (newValue, oldValue) => {
    if (oldValue && !newValue) {
        // Modal was closed
        internalSubmitting.value = false;
    }
});

/**
 * Expose methods for external control
 */
defineExpose({
    /** Close the modal programmatically */
    close: handleClose,
    /** Submit the form programmatically */
    submit: handleSubmit,
});
</script>

<template>
    <BaseModal
        :open="open"
        :title="title"
        :description="description"
        :size="size"
        :show-close="true"
        :prevent-close="preventClose"
        :content-class="contentClass"
        :header-class="headerClass"
        :body-class="cn('p-0', bodyClass)"
        @update:open="handleOpenChange"
        @close="handleClose"
    >
        <!-- Custom header slot passthrough -->
        <template v-if="$slots.header" #header>
            <slot name="header" />
        </template>

        <!-- Form wrapper -->
        <form
            :class="cn('flex flex-col', formClass)"
            @submit.prevent="handleSubmit"
        >
            <!-- Form content -->
            <div class="flex-1 px-10 py-10">
                <slot :form="form" :loading="isLoading" />
            </div>

            <!-- Form footer with actions -->
            <div
                :class="cn(
                    'flex items-center justify-end gap-3 px-10 py-10',
                    footerClass
                )"
            >
                <!-- Custom footer prepend slot -->
                <slot name="footer-prepend" :form="form" :loading="isLoading" />

                <!-- Cancel button -->
                <Button
                    v-if="showCancel"
                    type="button"
                    variant="ghost"
                    class="text-gray-700 hover:text-gray-900"
                    :disabled="isLoading"
                    @click="handleCancel"
                >
                    {{ cancelText }}
                </Button>

                <!-- Custom actions slot (replaces default submit button) -->
                <slot name="actions" :form="form" :loading="isLoading" :submit="handleSubmit">
                    <!-- Default submit button -->
                    <Button
                        type="submit"
                        variant="primary"
                        class="bg-eventlink"
                        :loading="isLoading"
                        :disabled="isSubmitDisabled"
                    >
                        {{ submitButtonText }}
                    </Button>
                </slot>

                <!-- Custom footer append slot -->
                <slot name="footer-append" :form="form" :loading="isLoading" />
            </div>
        </form>
    </BaseModal>
</template>
