<script setup lang="ts">
import { cn } from '@/lib/utils';
import { computed } from 'vue';

interface AvatarProps {
    src?: string;
    alt?: string;
    size?: '3xs' | '2xs' | 'xs' | 'sm' | 'md' | 'lg' | 'xl' | '2xl' | '3xl';
    text?: string;
    class?: string;
}

const props = withDefaults(defineProps<AvatarProps>(), {
    alt: 'Avatar',
});

/**
 * Extract pixel size from custom Tailwind classes like:
 * - size-[100px], size-[80px]
 * - h-[55px] w-[55px]
 * - w-8 h-8 (Tailwind spacing: 8 = 32px)
 * - lg:size-[80px] (with responsive prefix)
 *
 * Returns the BASE (non-responsive) size for consistent text scaling.
 */
const extractPixelSize = (classString?: string): number | null => {
    if (!classString) return null;

    // Match size-[Npx] or h-[Npx] or w-[Npx] WITHOUT responsive prefix (base size)
    // This ensures text size is based on the default/mobile size
    const bracketMatch = classString.match(/(?:^|\s)(?:size|h|w)-\[(\d+)px\]/);
    if (bracketMatch) {
        return parseInt(bracketMatch[1], 10);
    }

    // Match Tailwind spacing classes like h-8, w-10, size-12 WITHOUT responsive prefix
    // Tailwind spacing: 1 = 4px, so multiply by 4
    const spacingMatch = classString.match(/(?:^|\s)(?:size|h|w)-(\d+)(?:\s|$)/);
    if (spacingMatch) {
        return parseInt(spacingMatch[1], 10) * 4;
    }

    return null;
};

/**
 * Map pixel size to appropriate text size class.
 * Text should be roughly 40% of avatar size for good proportions.
 */
const getTextSizeClass = (pixelSize: number): string => {
    if (pixelSize <= 24) return 'text-[8px]';
    if (pixelSize <= 32) return 'text-xs';
    if (pixelSize <= 40) return 'text-sm';
    if (pixelSize <= 48) return 'text-base';
    if (pixelSize <= 56) return 'text-lg';
    if (pixelSize <= 72) return 'text-xl';
    if (pixelSize <= 88) return 'text-2xl';
    if (pixelSize <= 104) return 'text-3xl';
    return 'text-4xl';
};

const avatarClass = computed(() => {
    // If using the size prop, UAvatar handles text sizing automatically
    if (props.size) {
        return cn(props.class);
    }

    // Extract pixel size from custom classes
    const pixelSize = extractPixelSize(props.class);

    // If we found a custom size, add appropriate text sizing
    if (pixelSize) {
        const textClass = getTextSizeClass(pixelSize);
        return cn(props.class, textClass);
    }

    return cn(props.class);
});
</script>

<template>
    <UAvatar :src="src" :alt="alt" :size="size" :text="text" :class="avatarClass">
        <template v-if="$slots.default" #default>
            <slot />
        </template>
    </UAvatar>
</template>
