import { useColorMode as useVueUseColorMode } from '@vueuse/core';
import { computed, onMounted } from 'vue';

type Appearance = 'light' | 'dark' | 'system';

export function updateTheme() {
    if (typeof window === 'undefined') {
        return;
    }

    // Force light mode using VueUse's color mode
    const colorMode = useVueUseColorMode();
    colorMode.value = 'light';
}

export function initializeTheme() {
    if (typeof window === 'undefined') {
        return;
    }

    // Force light mode
    updateTheme();
}

export function useAppearance() {
    const colorMode = useVueUseColorMode();

    onMounted(() => {
        // Force light mode on mount
        colorMode.value = 'light';
    });

    const appearance = computed({
        get: () => 'light' as Appearance,
        set: () => {
            // Always stay in light mode
            colorMode.value = 'light';
        },
    });

    function updateAppearance() {
        // Always enforce light mode
        colorMode.value = 'light';
    }

    return {
        appearance,
        updateAppearance,
    };
}
