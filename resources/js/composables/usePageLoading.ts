import { router } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';

const isLoading = ref(false);

let showTimeout: ReturnType<typeof setTimeout> | null = null;
let hideTimeout: ReturnType<typeof setTimeout> | null = null;
let shownAt: number | null = null;
let initialized = false;
let handledBySuccess = false;

export function usePageLoading() {
    if (!initialized) {
        initialized = true;

        router.on('start', (event) => {
            if (event.detail.visit.method !== 'get') {
                return;
            }

            // Skip partial reloads (deferred props, lazy data)
            if (event.detail.visit.only && event.detail.visit.only.length > 0) {
                return;
            }

            // New navigation — cancel any pending hide and reset flag
            if (hideTimeout) {
                clearTimeout(hideTimeout);
                hideTimeout = null;
            }
            handledBySuccess = false;

            if (showTimeout) {
                clearTimeout(showTimeout);
            }

            showTimeout = setTimeout(() => {
                isLoading.value = true;
                shownAt = Date.now();
            }, 200);
        });

        // Primary: hide after Vue renders the new page
        router.on('success', () => {
            handledBySuccess = true;
            nextTick(() => {
                requestAnimationFrame(() => {
                    scheduleHide();
                });
            });
        });

        // Fallback: hide on errors/cancellation (success won't fire)
        router.on('finish', () => {
            if (!handledBySuccess) {
                scheduleHide();
            }
        });
    }

    return { isLoading };
}

function scheduleHide(): void {
    if (showTimeout) {
        clearTimeout(showTimeout);
        showTimeout = null;
    }

    if (!isLoading.value) {
        return;
    }

    const elapsed = Date.now() - (shownAt ?? 0);
    const remaining = Math.max(0, 300 - elapsed);

    hideTimeout = setTimeout(() => {
        isLoading.value = false;
        shownAt = null;
        hideTimeout = null;
    }, remaining);
}
