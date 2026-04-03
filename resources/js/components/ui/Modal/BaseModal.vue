<script setup lang="ts">
import { cn } from '@/lib/utils';
import { Icon } from '@iconify/vue';
import type { ClassValue } from 'clsx';
import { computed } from 'vue';

/**
 * Modal size variants
 * - sm: Small modal (max-w-sm, 384px) - for simple confirmations
 * - md: Medium modal (max-w-md, 448px) - for standard dialogs
 * - lg: Large modal (max-w-lg, 512px) - for forms with more content
 * - xl: Extra large modal (max-w-xl, 576px) - for complex forms
 * - 2xl: Double extra large modal (max-w-2xl, 672px) - for multi-column layouts
 * - 4xl: Quadruple extra large modal (max-w-4xl, 896px) - for wide content
 * - 5xl: Quintuple extra large modal (max-w-5xl, 1024px) - for very wide content
 * - full: Full width modal (max-w-full) - for maximum space
 */
type ModalSize = 'sm' | 'md' | 'lg' | 'xl' | '2xl' | '4xl' | '5xl' | 'full';

/**
 * Props interface for the BaseModal component
 */
interface Props {
    /** Controls the open/closed state of the modal */
    open: boolean;
    /** Modal title displayed in the header */
    title?: string;
    /** Optional description displayed below the title */
    description?: string;
    /** Size variant of the modal */
    size?: ModalSize;
    /** Whether to show the close button in the header */
    showClose?: boolean;
    /** Whether to prevent closing via overlay click or escape key */
    preventClose?: boolean;
    /** Custom class for the modal content wrapper */
    contentClass?: ClassValue;
    /** Custom class for the modal header */
    headerClass?: ClassValue;
    /** Custom class for the modal body */
    bodyClass?: ClassValue;
    /** Custom class for the modal footer */
    footerClass?: ClassValue;
    /** Custom class for the modal overlay */
    overlayClass?: ClassValue;
}

const props = withDefaults(defineProps<Props>(), {
    size: 'md',
    showClose: true,
    preventClose: false,
});

const emit = defineEmits<{
    /** Emitted when the modal open state changes */
    'update:open': [value: boolean];
    /** Emitted when the modal is closed */
    close: [];
}>();

/**
 * Size variant styles mapping to Tailwind max-width classes
 */
const sizeStyles: Record<ModalSize, string> = {
    sm: 'sm:max-w-sm',
    md: 'sm:max-w-md',
    lg: 'sm:max-w-lg',
    xl: 'sm:max-w-xl',
    '2xl': 'sm:max-w-2xl',
    '4xl': 'sm:max-w-4xl',
    '5xl': 'sm:max-w-5xl',
    full: 'sm:max-w-full',
};

/**
 * Handle modal close action
 */
const handleClose = () => {
    if (props.preventClose) return;
    emit('update:open', false);
    emit('close');
};

/**
 * Handle open state changes from UModal
 */
const handleOpenChange = (value: boolean) => {
    if (!value && props.preventClose) return;
    emit('update:open', value);
    if (!value) {
        emit('close');
    }
};

/**
 * Computed UI configuration for UModal
 */
const uiConfig = computed(() => ({
    content: cn(sizeStyles[props.size], 'rounded-[20px] divide-y-0', props.contentClass),
    // Hide default UModal header/title/description - we render our own
    title: 'sr-only',
    description: 'sr-only',
    header: 'hidden',
    body: '!p-[40px]',
    footer: 'hidden',
    overlay: props.overlayClass ? cn(props.overlayClass) : undefined,
}));

/**
 * Computed class for the header section
 */
const headerClasses = computed(() =>
    cn(
        'flex items-center justify-between gap-4',
        props.headerClass
    )
);

/**
 * Computed class for the body section
 */
const bodyClasses = computed(() =>
    cn(
        'flex-1 overflow-y-auto',
        props.bodyClass
    )
);

/**
 * Computed class for the footer section
 */
const footerClasses = computed(() =>
    cn(
        'flex items-center justify-between gap-3',
        props.footerClass
    )
);
</script>

<template>
    <UModal
        :open="open"
        :close="showClose && !preventClose"
        :title="title || 'Modal'"
        :description="description || ''"
        :ui="uiConfig"
        @update:open="handleOpenChange"
    >
        <template #body>
            <div class="flex flex-col">
                <!-- Header Section -->
                <div
                    v-if="title || description || $slots.header || showClose"
                    :class="headerClasses"
                >
                    <div class="flex-1">
                        <!-- Custom header slot -->
                        <slot name="header">
                            <h2
                                v-if="title"
                                class="text-lg font-semibold text-gray-900"
                            >
                                {{ title }}
                            </h2>
                            <p
                                v-if="description"
                                class="mt-1 text-sm text-gray-500"
                            >
                                {{ description }}
                            </p>
                        </slot>
                    </div>

                    <!-- Close button -->
                    <button
                        v-if="showClose && !preventClose"
                        type="button"
                        class="shrink-0 rounded-lg p-1.5 text-gray-400 transition-colors hover:bg-gray-100 hover:text-gray-500 focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2"
                        aria-label="Close modal"
                        @click="handleClose"
                    >
                        <Icon
                            icon="heroicons:x-mark-20-solid"
                            class="h-5 w-5"
                            aria-hidden="true"
                        />
                    </button>
                </div>

                <!-- Body Section -->
                <div :class="bodyClasses">
                    <slot :close="handleClose" />
                </div>

                <!-- Footer Section -->
                <div
                    v-if="$slots.footer"
                    :class="footerClasses"
                >
                    <slot name="footer" :close="handleClose" />
                </div>
            </div>
        </template>
    </UModal>
</template>
