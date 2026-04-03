<script setup lang="ts">
import { cn } from '@/lib/utils';
import { Icon } from '@iconify/vue';
import type { ClassValue } from 'clsx';
import { computed, onUnmounted, ref, useSlots, watch } from 'vue';

/**
 * Button variant types — color-agnostic structural styles
 * - primary: Solid filled button — consumer provides bg color via class
 * - secondary: Outline/bordered button — consumer provides border-color and text-color via class
 * - ghost: Transparent button — consumer provides text-color via class
 */
type ButtonVariant = 'primary' | 'secondary' | 'ghost';

/**
 * Button size variants
 * - xs: Extra small size (px-2 py-0, text-xs) - for tight spaces
 * - sm: Compact size (px-3 py-[1px], text-sm)
 * - md: Default size (px-4 py-[2px], text-base)
 * - lg: Large/prominent size (px-6 py-[3px], text-lg)
 */
type ButtonSize = 'xs' | 'sm' | 'md' | 'lg';

/**
 * Props interface for the simplified EventLink Button component
 */
interface ButtonProps {
    /** Visual style variant of the button */
    variant?: ButtonVariant;
    /** Size of the button affecting padding and font size */
    size?: ButtonSize;
    /** Iconify icon name to display before the button text (e.g., 'mdi:plus') */
    leadingIcon?: string;
    /** Iconify icon name to display after the button text (e.g., 'mdi:arrow-right') */
    trailingIcon?: string;
    /** Whether the button is disabled */
    disabled?: boolean;
    /** Whether the button is in a loading state (shows spinner and disables interaction) */
    loading?: boolean;
    /** HTML button type attribute */
    type?: 'button' | 'submit' | 'reset';
    /** Additional CSS classes to apply to the button */
    class?: ClassValue;
    /** Force icon-only mode (square button with just an icon) */
    iconOnly?: boolean;
}

const props = withDefaults(defineProps<ButtonProps>(), {
    variant: 'primary',
    size: 'md',
    type: 'button',
    disabled: false,
    loading: false,
    iconOnly: false,
});

// Access slots to detect if there's text content
const slots = useSlots();

/**
 * Size variant styles mapping
 * Each size defines padding and font-size classes
 */
const sizeStyles: Record<ButtonSize, string> = {
    xs: 'px-2 py-0 text-xs',
    sm: 'px-3 py-[1px] text-sm',
    md: 'px-4 py-[2px] text-base',
    lg: 'px-6 py-[3px] text-lg',
};

/**
 * Icon-only button size styles (square aspect ratio)
 * Uses fixed width/height for consistent square buttons
 */
const iconOnlySizeStyles: Record<ButtonSize, string> = {
    xs: 'w-5 h-5',   // 20px - extra compact icon button
    sm: 'w-6 h-6',   // 24px - matches typical compact icon button
    md: 'w-8 h-8',   // 32px - matches typical medium icon button
    lg: 'w-10 h-10', // 40px - matches typical large icon button
};

/**
 * Icon size mapping based on button size
 * Icons scale proportionally with button size
 */
const iconSizes: Record<ButtonSize, string> = {
    xs: '14',
    sm: '16',
    md: '18',
    lg: '22',
};

/**
 * Gap between icon and text based on button size
 */
const iconGapStyles: Record<ButtonSize, string> = {
    xs: 'gap-1',
    sm: 'gap-1.5',
    md: 'gap-2',
    lg: 'gap-2.5',
};

/**
 * Variant styles mapping — color-agnostic structural styles only
 * Consumers provide colors via Tailwind classes (e.g., bg-eventlink, text-[#323232])
 */
const variantStyles: Record<ButtonVariant, string> = {
    // Solid filled button — consumer provides bg color via class
    primary: [
        'text-white',
        'hover:brightness-110 hover:scale-[1.02]',
        'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-current focus-visible:ring-offset-2',
        'active:scale-[0.92] active:brightness-95',
    ].join(' '),
    // Outline/bordered button — consumer provides border-color and text-color via class
    secondary: [
        'bg-transparent border-2',
        'hover:scale-[1.02]',
        'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-current focus-visible:ring-offset-2',
        'active:scale-[0.92]',
    ].join(' '),
    // Transparent button — consumer provides text-color via class
    ghost: [
        'bg-transparent font-light',
        'hover:bg-black/5 hover:scale-[1.02]',
        'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-current focus-visible:ring-offset-2',
        'active:scale-[0.92] active:bg-black/10',
    ].join(' '),
};

/**
 * Whether the button has any icons (leading or trailing)
 */
const hasIcons = computed(() => props.leadingIcon || props.trailingIcon);

/**
 * Determines if the button should render in icon-only mode (square aspect ratio)
 * This is true when:
 * - The iconOnly prop is explicitly set to true, OR
 * - There's no default slot content AND the button has an icon (leading, trailing, or loading)
 */
const isIconOnly = computed(() => {
    if (props.iconOnly) return true;

    // Check if there's a default slot with content
    const defaultSlot = slots.default?.();
    const hasSlotContent = defaultSlot && defaultSlot.some(vnode => {
        // Check for text content
        if (typeof vnode.children === 'string') {
            return vnode.children.trim().length > 0;
        }
        // Check for other VNode children
        return vnode.children !== null && vnode.children !== undefined;
    });

    // Icon-only if no slot content but has an icon or is loading
    return !hasSlotContent && (hasIcons.value || props.loading);
});

/**
 * Computed icon size based on button size
 */
const iconSize = computed(() => iconSizes[props.size]);

/**
 * Whether the button is in a disabled state (either explicitly disabled or loading)
 */
const isDisabled = computed(() => props.disabled || props.loading);

/**
 * Delayed loading styles state
 * This allows the spring animation to complete before applying visual loading styles (opacity, pointer-events).
 * The button is still functionally disabled immediately via the native disabled attribute.
 */
const delayedLoadingStyles = ref(false);
let loadingStylesTimeout: ReturnType<typeof setTimeout> | null = null;

watch(
    () => props.loading,
    (isLoading) => {
        if (loadingStylesTimeout) {
            clearTimeout(loadingStylesTimeout);
            loadingStylesTimeout = null;
        }

        if (isLoading) {
            // Delay visual loading styles to allow spring animation to complete
            loadingStylesTimeout = setTimeout(() => {
                delayedLoadingStyles.value = true;
            }, 250);
        } else {
            // Immediately remove loading styles when loading ends
            delayedLoadingStyles.value = false;
        }
    }
);

onUnmounted(() => {
    if (loadingStylesTimeout) {
        clearTimeout(loadingStylesTimeout);
    }
});

/**
 * Computed class that combines base, size, and variant styles
 */
const buttonClass = computed(() =>
    cn(
        // Base styles with smooth transitions for all interactive states
        // transition-all covers: opacity, background-color, border-color, transform (scale), filter (brightness), box-shadow (ring)
        'inline-flex items-center justify-center font-medium rounded-lg whitespace-nowrap shrink-0',
        'transition-all duration-250 cubic-bezier(0.22, 1.8, 0.36, 1)',
        // Size-specific styles: use icon-only styles for square buttons, regular styles otherwise
        isIconOnly.value ? iconOnlySizeStyles[props.size] : sizeStyles[props.size],
        // Variant-specific styles
        variantStyles[props.variant],
        // Gap for icon spacing (only when icons are present or loading AND not icon-only)
        !isIconOnly.value && (hasIcons.value || props.loading) && iconGapStyles[props.size],
        // Disabled state (immediate visual feedback)
        props.disabled && 'opacity-50 cursor-not-allowed pointer-events-none',
        // Loading state visual styles (delayed to allow spring animation to complete)
        // Note: button is functionally disabled immediately via native disabled attribute
        !props.disabled && delayedLoadingStyles.value && 'opacity-50 cursor-not-allowed pointer-events-none',
        // Normal cursor when not disabled
        !isDisabled.value && 'cursor-pointer',
        // Custom classes passed via props
        props.class
    )
);
</script>

<template>
    <button
        :type="props.type"
        :disabled="isDisabled"
        :class="buttonClass"
        :aria-disabled="isDisabled"
        :aria-busy="props.loading"
    >
        <!-- Loading spinner (replaces leading icon when loading) -->
        <Icon
            v-if="props.loading"
            icon="mdi:loading"
            :width="iconSize"
            :height="iconSize"
            class="shrink-0 animate-spin"
            aria-hidden="true"
        />

        <!-- Leading icon (hidden when loading) -->
        <Icon
            v-else-if="props.leadingIcon"
            :icon="props.leadingIcon"
            :width="iconSize"
            :height="iconSize"
            class="shrink-0"
            aria-hidden="true"
        />

        <!-- Button content -->
        <slot />

        <!-- Trailing icon -->
        <Icon
            v-if="props.trailingIcon && !props.loading"
            :icon="props.trailingIcon"
            :width="iconSize"
            :height="iconSize"
            class="shrink-0"
            aria-hidden="true"
        />
    </button>
</template>
