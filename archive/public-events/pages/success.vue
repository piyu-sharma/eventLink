<script setup lang="ts">
import Ticket from '@/components/shared/display/Ticket.vue';
import Button from '@/components/ui/Button.vue';
import { Icon } from '@iconify/vue';
import { router } from '@inertiajs/vue3';
import html2canvas from 'html2canvas';
import { onMounted, onUnmounted, ref } from 'vue';

interface UserData {
    full_name?: string;
    display_name: string;
    job_title?: string;
    organization?: string;
    based_location?: string;
    avatar_path?: string | null;
    events_count?: number;
    connections_count?: number;
}

const props = defineProps<{
    order?: {
        order_number: string;
        total: string | number;
        currency: string;
        paid_at: string;
        event: {
            name: string;
            start_date: string;
            end_date: string;
            venue: string;
        };
        items: Array<{
            ticket_code: string;
            ticket: {
                name: string;
            };
            price: string | number;
        }>;
    };
    userData?: UserData;
}>();

const isPolling = ref(false);
const pollingTimeout = ref<number | null>(null);
const maxPollingDuration = 30000; // 30 seconds
const pollingInterval = 2000; // 2 seconds
const startTime = ref<number>(0);
const ticketRefs = ref<InstanceType<typeof Ticket>[]>([]);
const isDownloading = ref<Record<number, boolean>>({});

const startPolling = () => {
    if (props.order && (!props.order.items || props.order.items.length === 0)) {
        isPolling.value = true;
        startTime.value = Date.now();
        pollForOrderItems();
    }
};

const pollForOrderItems = () => {
    if (Date.now() - startTime.value > maxPollingDuration) {
        isPolling.value = false;
        return;
    }

    pollingTimeout.value = window.setTimeout(() => {
        router.reload({
            only: ['order'],
            onSuccess: () => {
                // If we now have items, stop polling
                if (props.order?.items && props.order.items.length > 0) {
                    isPolling.value = false;
                } else {
                    // Continue polling
                    pollForOrderItems();
                }
            },
        });
    }, pollingInterval);
};

const stopPolling = () => {
    if (pollingTimeout.value) {
        clearTimeout(pollingTimeout.value);
        pollingTimeout.value = null;
    }
    isPolling.value = false;
};

const downloadTicket = async (index: number) => {
    const ticketComponent = ticketRefs.value[index];
    if (!ticketComponent) return;

    const element = ticketComponent.ticketRef;
    if (!element) return;

    try {
        isDownloading.value[index] = true;

        // Wait for all images to load before capturing
        const images = element.querySelectorAll('img');
        const imageLoadPromises = Array.from(images).map((img) => {
            if (img.complete) {
                return Promise.resolve();
            }
            return new Promise((resolve) => {
                img.onload = () => resolve(undefined);
                img.onerror = () => resolve(undefined); // Resolve even on error to not block
                // Timeout after 5 seconds
                setTimeout(() => resolve(undefined), 5000);
            });
        });

        await Promise.all(imageLoadPromises);

        // Small delay to ensure DOM is fully rendered
        await new Promise((resolve) => setTimeout(resolve, 100));

        // Generate canvas from the ticket element
        const canvas = await html2canvas(element, {
            backgroundColor: '#4B2976',
            scale: 2, // Higher quality
            logging: false,
            useCORS: false,
            allowTaint: false,
            proxy: '/proxy/image',
            onclone: (clonedDoc) => {
                const currentDomain = window.location.origin;

                // Replace external image URLs with proxy URLs (but not same-origin images)
                const clonedImages = clonedDoc.querySelectorAll('img');
                clonedImages.forEach((img) => {
                    if (img.src && img.src.startsWith('http') && !img.src.startsWith(currentDomain)) {
                        img.src = `/proxy/image?url=${encodeURIComponent(img.src)}`;
                    }
                });

                // Replace external background images with proxy URLs (but not same-origin images)
                const clonedElements = clonedDoc.querySelectorAll('*');
                clonedElements.forEach((el) => {
                    const htmlEl = el as HTMLElement;
                    const bgImage = htmlEl.style.backgroundImage;
                    if (bgImage && bgImage !== 'none') {
                        const urlMatch = bgImage.match(/url\(['"]?([^'"]+)['"]?\)/);
                        if (urlMatch && urlMatch[1] && urlMatch[1].startsWith('http') && !urlMatch[1].startsWith(currentDomain)) {
                            const proxyUrl = `/proxy/image?url=${encodeURIComponent(urlMatch[1])}`;
                            htmlEl.style.backgroundImage = `url('${proxyUrl}')`;
                        }
                    }
                });

                // Convert oklch colors to rgb for compatibility
                const clonedElement = clonedDoc.querySelector('[class*="bg-eventlink"]') as HTMLElement;
                if (clonedElement) {
                    clonedElement.style.backgroundColor = '#4B2976';
                }

                // Handle any other oklch colors
                clonedElements.forEach((el: Element) => {
                    const htmlEl = el as HTMLElement;
                    const computedStyle = window.getComputedStyle(el);

                    // Replace oklch colors with fallback colors
                    if (computedStyle.backgroundColor?.includes('oklch')) {
                        htmlEl.style.backgroundColor = 'transparent';
                    }
                    if (computedStyle.color?.includes('oklch')) {
                        htmlEl.style.color = 'inherit';
                    }
                });
            },
        });

        // Convert to blob
        canvas.toBlob(async (blob) => {
            if (!blob) return;

            // Generate filename: EventName+TicketID
            const eventName = props.order?.event.name || 'Event';
            const ticketCode = props.order?.items[index]?.ticket_code || 'Ticket';
            const sanitizedEventName = eventName.replace(/[^a-zA-Z0-9]/g, '');
            const fileName = `${sanitizedEventName}+${ticketCode}.png`;

            // Try to use Web Share API for mobile devices
            if (navigator.share && navigator.canShare) {
                const file = new File([blob], fileName, { type: 'image/png' });
                if (navigator.canShare({ files: [file] })) {
                    try {
                        await navigator.share({
                            files: [file],
                            title: 'Event Ticket',
                            text: 'My event ticket',
                        });
                        return;
                    } catch {
                        // If sharing fails, fall back to download
                    }
                }
            }

            // Fallback to direct download
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = fileName;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(url);
        }, 'image/png');
    } catch (error) {
        console.error('Error downloading ticket:', error);
    } finally {
        isDownloading.value[index] = false;
    }
};

onMounted(() => {
    startPolling();
});

onUnmounted(() => {
    stopPolling();
});
</script>

<template>
    <div class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-eventlink">
        <img src="/storage/backgrounds/eventlink-bg-icon.svg" alt="EventLink Logo" class="absolute inset-0 z-0 h-full w-full scale-110 object-cover" />

        <div class="z-10 container mx-auto py-14">
            <!-- Success Header -->
            <div class="mb-2 flex justify-center">
                <h1 class="text-[24px] font-medium text-white">Purchase successful!</h1>
            </div>

            <!-- Loading State -->
            <div v-if="!order || !order.items || order.items.length === 0" class="flex flex-col items-center gap-4">
                <div class="text-center text-white">
                    <div class="mb-2 flex items-center justify-center gap-3">
                        <Icon icon="svg-spinners:3-dots-fade" class="size-8" />
                        <p class="text-lg font-medium">Processing your tickets...</p>
                    </div>
                    <p class="text-sm text-white/80">This usually takes just a few seconds</p>
                </div>

                <!-- Loading skeleton -->
                <div class="mt-6 flex flex-col gap-[30px]">
                    <div class="flex w-full max-w-[342px] animate-pulse flex-col gap-5 rounded-[20px] bg-white/10 p-5 sm:max-w-md md:max-w-lg">
                        <div class="h-[120px] rounded-[10px] bg-white/20"></div>
                        <div class="h-[100px] rounded-[10px] bg-white/20"></div>
                    </div>
                </div>
            </div>

            <!-- Tickets -->
            <div v-else class="flex flex-col items-center gap-[30px]">
                <div v-for="(item, index) in order.items" :key="index" class="flex w-full max-w-[342px] flex-col sm:max-w-md md:max-w-[400px]">
                    <!-- Ticket Container (for screenshot) -->
                    <Ticket
                        :ref="
                            (el) => {
                                if (el) ticketRefs[index] = el as InstanceType<typeof Ticket>;
                            }
                        "
                        :ticket-code="item.ticket_code"
                        :user-data="userData"
                        color-gradient="linear-gradient(90deg, #4B2976 18%, #B53A70 100%)"
                    />

                    <!-- Action Buttons -->
                    <div class="mt-2 flex gap-2.5">
                        <Button variant="solid" class="flex-1 gap-2 bg-white">
                            <Icon icon="material-symbols:calendar-today" class="text-black" />
                            <span class="text-[14px] font-normal text-black">Add to Calender</span>
                        </Button>
                        <Button
                            variant="solid"
                            class="flex-1 gap-2 text-white"
                            color="accent"
                            :disabled="isDownloading[index]"
                            @click="downloadTicket(index)"
                        >
                            <Icon v-if="isDownloading[index]" icon="svg-spinners:3-dots-fade" />
                            <Icon v-else icon="material-symbols:download" />
                            <span class="text-[14px] font-normal">{{ isDownloading[index] ? 'Saving...' : 'Save to Gallery' }}</span>
                        </Button>
                    </div>
                    <div class="mt-10 flex justify-center px-4">
                        <Button class="bg-white text-black" size="sm" @click="() => router.visit('/')"> Go Back </Button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
