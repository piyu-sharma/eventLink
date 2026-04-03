<script setup lang="ts">
import ContactCard from '@/components/shared/display/ContactCard.vue';
import OrganizerQuestionForm from '@/components/features/organiser/OrganizerQuestionForm.vue';
import Stepper from '@/components/shared/forms/Stepper.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import BizSeedLayout from '@/layouts/events/Bizseed.vue';
import { Icon } from '@iconify/vue';
import { usePage } from '@inertiajs/vue3';
import DOMPurify from 'dompurify';
import { marked } from 'marked';
import { computed, ref } from 'vue';

const page = usePage();

interface Promotion {
    id: number;
    name: string;
    description: string | null;
    type: 'percentage' | 'fixed' | 'early_bird';
    value: number;
    min_quantity: number;
    max_quantity: number | null;
    valid_from: string | null;
    valid_until: string | null;
}

interface OrganizerQuestion {
    id: number;
    question_text_en: string;
    question_text_th: string | null;
    field_type: 'text' | 'textarea' | 'radio' | 'checkbox' | 'select' | 'rating' | 'button_group';
    field_options: any;
    validation_rules: any;
    required: boolean;
}

const props = defineProps<{
    tickets: Array<{
        id: number;
        name: string;
        price: number;
        description: string;
        quantity: number | null;
        max_per_user: number | null;
        quantity_sold: number;
        remaining_quantity: number | null;
        is_available: boolean;
        user_purchased_quantity: number;
        can_user_purchase: boolean;
        has_user_purchased: boolean;
        promotions: Promotion[];
    }>;
    questions: OrganizerQuestion[];
}>();

const user = computed(() => page.props.auth?.user);

const userData = computed(() => {
    if (!user.value) return undefined;

    return {
        full_name: user.value.full_name,
        avatar_path: user.value.avatar_path,
        display_name: user.value.display_name || user.value.full_name,
        job_title: user.value.job_title,
        organization: user.value.organization,
        based_location: user.value.based_location,
        roles: user.value.roles,
        events_count: user.value.events_count,
        connections_count: user.value.connections_count,
    };
});

const colorGradient = 'linear-gradient(90deg, #4B2976 18%, #B53A70 100%)';

const processing = ref(false);

const ticketCounts = ref(new Map<number, number>());

const organizerResponses = ref<Record<number, any>>({});
const organizerErrors = ref<Record<number, string>>({});

function updateTicketCount(ticketId: number, newQuantity: number) {
    if (newQuantity < 0) return;

    const ticket = props.tickets.find((t) => t.id === ticketId);
    if (!ticket) return;

    // Check if ticket is available and user can purchase
    if (newQuantity > 0 && !ticket.can_user_purchase) {
        if (!ticket.is_available) {
            alert('This ticket is sold out.');
            return;
        }
        if (ticket.has_user_purchased) {
            alert('You have already purchased the maximum allowed tickets for this type.');
            return;
        }
    }

    // Check if trying to purchase more than remaining
    if (newQuantity > 0 && ticket.remaining_quantity !== null && newQuantity > ticket.remaining_quantity) {
        alert(`Only ${ticket.remaining_quantity} ticket(s) remaining.`);
        return;
    }

    if (newQuantity === 0) {
        ticketCounts.value.delete(ticketId);
    } else {
        ticketCounts.value.set(ticketId, newQuantity);
    }
}

const hasSelectedTickets = computed(() => ticketCounts.value.size > 0);

const isFormValid = computed(() => {
    for (const question of props.questions) {
        if (question.required) {
            const response = organizerResponses.value[question.id];
            if (response === undefined || response === null || response === '' || (Array.isArray(response) && response.length === 0)) {
                return false;
            }
        }
    }
    return true;
});

const canCheckout = computed(() => hasSelectedTickets.value && isFormValid.value);

// Helper function to get max quantity user can purchase for a ticket
function getMaxQuantityForTicket(ticket: any): number {
    if (!ticket.is_available || ticket.has_user_purchased) {
        return 0;
    }

    let maxQuantity = Infinity;

    // Consider remaining quantity
    if (ticket.remaining_quantity !== null) {
        maxQuantity = Math.min(maxQuantity, ticket.remaining_quantity);
    }

    // Consider max per user limit
    if (ticket.max_per_user !== null) {
        const allowedQuantity = ticket.max_per_user - ticket.user_purchased_quantity;
        maxQuantity = Math.min(maxQuantity, allowedQuantity);
    }

    return Math.max(0, Math.min(maxQuantity, 10)); // Cap at 10 as a reasonable UI limit
}

// Helper function to check if a promotion is valid
function isPromotionValid(promotion: Promotion): boolean {
    const now = new Date();

    if (promotion.valid_from && new Date(promotion.valid_from) > now) {
        return false;
    }

    if (promotion.valid_until && new Date(promotion.valid_until) < now) {
        return false;
    }

    return true;
}

// Helper function to check if promotion is applicable for quantity
function isPromotionApplicable(promotion: Promotion, quantity: number): boolean {
    if (quantity < promotion.min_quantity) {
        return false;
    }

    if (promotion.max_quantity && quantity > promotion.max_quantity) {
        return false;
    }

    return true;
}

// Helper function to calculate discount
function calculateDiscount(promotion: Promotion, price: number, quantity: number): number {
    if (!isPromotionValid(promotion) || !isPromotionApplicable(promotion, quantity)) {
        return 0;
    }

    const totalPrice = price * quantity;

    if (promotion.type === 'percentage' || promotion.type === 'early_bird') {
        return Math.round(totalPrice * (promotion.value / 100) * 100) / 100;
    }

    return Math.min(promotion.value, totalPrice);
}

// Get best promotion for a ticket and quantity
function getBestPromotion(
    ticket: { promotions: Promotion[]; price: number },
    quantity: number,
): {
    promotion: Promotion | null;
    discount: number;
} {
    let bestPromotion: Promotion | null = null;
    let bestDiscount = 0;

    for (const promotion of ticket.promotions) {
        const discount = calculateDiscount(promotion, ticket.price, quantity);
        if (discount > bestDiscount) {
            bestDiscount = discount;
            bestPromotion = promotion;
        }
    }

    return { promotion: bestPromotion, discount: bestDiscount };
}

const selectedTicketsDetails = computed(() => {
    return Array.from(ticketCounts.value.entries())
        .map(([ticketId, quantity]) => {
            const ticket = props.tickets.find((t) => t.id === ticketId);
            if (!ticket) return null;

            const { promotion, discount } = getBestPromotion(ticket, quantity);

            return {
                ...ticket,
                id: ticketId,
                quantity: quantity,
                appliedPromotion: promotion,
                discount: discount,
                subtotal: ticket.price * quantity,
                finalPrice: ticket.price * quantity - discount,
            };
        })
        .filter((t) => t && t.id && t.quantity > 0) as Array<{
        id: number;
        name: string;
        price: number;
        description: string;
        promotions: Promotion[];
        quantity: number;
        appliedPromotion: Promotion | null;
        discount: number;
        subtotal: number;
        finalPrice: number;
    }>;
});

const total = computed(() => {
    let currentTotal = 0;
    for (const item of selectedTicketsDetails.value) {
        currentTotal += item.finalPrice;
    }
    return currentTotal;
});

const totalDiscount = computed(() => {
    let discount = 0;
    for (const item of selectedTicketsDetails.value) {
        discount += item.discount;
    }
    return discount;
});

const handleCheckout = async () => {
    if (!hasSelectedTickets.value) {
        console.error('No tickets selected. Checkout button should be disabled.');
        return;
    }

    if (!isFormValid.value) {
        organizerErrors.value = {};
        for (const question of props.questions) {
            if (question.required) {
                const response = organizerResponses.value[question.id];
                if (response === undefined || response === null || response === '' || (Array.isArray(response) && response.length === 0)) {
                    organizerErrors.value[question.id] = 'This field is required.';
                }
            }
        }
        alert('Please answer all required questions before checkout.');
        return;
    }

    processing.value = true;

    const items = Array.from(ticketCounts.value.entries()).map(([ticket_id, quantity]) => ({
        ticket_id,
        quantity,
    }));

    try {
        const response = await fetch('/checkout/create-session', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
            },
            body: JSON.stringify({
                items: items,
                organizer_responses: organizerResponses.value,
            }),
        });

        if (!response.ok) {
            const errorData = await response.json().catch(() => ({
                message: 'An error occurred. Please try again.',
            }));

            // Show validation errors or generic error to user
            const errorMessage = errorData.errors
                ? Object.values(errorData.errors).flat().join(', ')
                : errorData.message || 'Checkout failed. Please try again.';

            alert(errorMessage);
            processing.value = false;
            return;
        }

        const data = await response.json();

        if (data.url) {
            window.location.href = data.url;
        } else {
            throw new Error('No checkout URL received');
        }
    } catch (error) {
        console.error('Checkout error:', error);
        alert('An unexpected error occurred. Please try again.');
        processing.value = false;
    }
};

// Helper function to parse markdown and sanitize HTML
function parseMarkdown(markdown: string): string {
    const rawHtml = marked.parse(markdown, { async: false, breaks: true }) as string;
    return DOMPurify.sanitize(rawHtml);
}
</script>

<template>
    <BizSeedLayout>
        <div class="px-4 py-8 md:px-20 lg:px-40">
            <div class="flex flex-col gap-10 md:flex-row">
                <div class="flex w-full shrink-0 flex-col gap-4 md:w-[342px]">
                    <div class="sticky top-4 flex flex-col gap-4">
                        <ContactCard :user-data="userData" :color-gradient="colorGradient" />
                        <!-- <div class="flex w-fit items-center gap-2 rounded-full bg-[#D9D9D9] px-4 py-1 text-[14px] text-[#777777]">
                            <Icon icon="material-symbols:fact-check" color="#777777" class="size-[22px]" />
                            <span class="flex items-center">Verified EventLink Passport</span>
                            <span class="cursor-pointer underline">Change buyer</span>
                        </div> -->

                        <Card>
                            <div class="flex flex-col gap-2">
                                <span class="text-[20px] font-medium">Your Order</span>
                                <span class="text-[14px]">Bizseed: Grow Your Entrepreneurial Spirit</span>
                            </div>
                            <div class="mt-4 flex flex-col gap-2">
                                <span class="text-[20px] font-medium">Ticket</span>

                                <div v-if="!hasSelectedTickets" class="text-[14px] text-gray-500">No tickets selected.</div>
                                <div v-else v-for="ticket in selectedTicketsDetails" :key="ticket.id" class="flex flex-col gap-1">
                                    <div class="flex flex-row justify-between gap-2">
                                        <div class="text-[14px]">{{ ticket.quantity }} x {{ ticket.name }}</div>
                                        <div class="text-[14px]">
                                            {{
                                                (ticket.subtotal || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
                                            }}
                                            THB
                                        </div>
                                    </div>
                                    <div v-if="ticket.appliedPromotion" class="flex items-center gap-1 text-[12px] text-green-600">
                                        <Icon icon="mdi:tag" class="size-3" />
                                        <span>{{ ticket.appliedPromotion.name }}</span>
                                        <span class="ml-auto">
                                            -{{ ticket.discount.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
                                            THB
                                        </span>
                                    </div>
                                </div>

                                <div class="mt-2 flex flex-row justify-between gap-2 border-t pt-2">
                                    <div class="text-[14px] font-medium">VAT (7%)</div>
                                    <div class="text-[14px]">Waived</div>
                                </div>
                                <div v-if="totalDiscount > 0" class="flex flex-row justify-between gap-2 text-green-600">
                                    <div class="text-[14px] font-medium">Total Discount</div>
                                    <div class="text-[14px] font-medium">
                                        -{{ totalDiscount.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }} THB
                                    </div>
                                </div>
                                <div class="flex flex-row justify-between gap-2">
                                    <div class="text-[14px] font-medium">Grand Total</div>
                                    <div class="text-[14px] font-bold">
                                        {{ total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }} THB
                                    </div>
                                </div>
                            </div>
                        </Card>
                        <!-- Desktop/Tablet register button -->
                        <Button
                            class="hidden justify-center rounded-[15px] text-[24px] font-bold text-white bg-eventlink disabled:opacity-50 md:flex"
                            size="lg"
                            :disabled="processing || !canCheckout"
                            @click="handleCheckout"
                        >
                            {{ processing ? 'Processing...' : 'Register and Pay' }}
                        </Button>
                    </div>
                </div>
                <div class="flex flex-1 flex-col gap-6">
                    <span class="text-[28px]">Choose your Ticket(s)</span>
                    <div>
                        <Card v-for="ticket in tickets" :key="ticket.id" class="mb-4">
                            <div class="flex flex-col justify-between sm:flex-row sm:items-start">
                                <div class="flex-grow">
                                    <div class="flex flex-col gap-2 md:flex-row md:items-center">
                                        <span class="text-[22px]">{{ ticket.name }}</span>
                                        <div v-if="ticket.promotions.length > 0" class="flex flex-wrap gap-2">
                                            <div
                                                v-for="promo in ticket.promotions.filter((p) => isPromotionValid(p))"
                                                :key="promo.id"
                                                class="rounded-full bg-green-100 px-2 py-0.5 text-[10px] font-medium text-green-700"
                                            >
                                                <Icon icon="mdi:tag" class="inline size-3" />
                                                <span v-if="promo.type === 'percentage' || promo.type === 'early_bird'">
                                                    {{ promo.value }}% off
                                                </span>
                                                <span v-else>{{ promo.value }} THB off</span>
                                                <span v-if="promo.min_quantity > 1">
                                                    ({{ promo.min_quantity }}{{ promo.max_quantity ? `-${promo.max_quantity}` : '+' }} tickets)
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <div
                                        class="prose prose-sm mt-8 max-w-none leading-4 text-gray-600 md:mt-4"
                                        v-html="parseMarkdown(ticket.description)"
                                    />

                                    <!-- Ticket availability status -->
                                    <div class="mt-4 flex flex-col gap-2">
                                        <div v-if="!ticket.is_available" class="flex items-center gap-1 text-[12px] text-red-600">
                                            <Icon icon="mdi:alert-circle" class="size-4" />
                                            <span class="font-medium">SOLD OUT</span>
                                        </div>
                                        <div v-else-if="ticket.has_user_purchased" class="flex items-center gap-1 text-[12px] text-orange-600">
                                            <Icon icon="mdi:check-circle" class="size-4" />
                                            <span class="font-medium">You have already purchased this ticket</span>
                                        </div>
                                        <div
                                            v-else-if="ticket.remaining_quantity !== null && ticket.remaining_quantity <= 3"
                                            class="flex items-center gap-1 text-[12px] text-orange-600"
                                        >
                                            <Icon icon="mdi:clock-alert" class="size-4" />
                                            <span class="font-medium">Only {{ ticket.remaining_quantity }} ticket(s) left!</span>
                                        </div>
                                    </div>

                                    <div
                                        v-if="ticketCounts.get(ticket.id) && getBestPromotion(ticket, ticketCounts.get(ticket.id) || 0).promotion"
                                        class="mt-2 flex items-center gap-1 text-[12px] text-green-600"
                                    >
                                        <Icon icon="mdi:check-circle" class="size-4" />
                                        <span>{{ getBestPromotion(ticket, ticketCounts.get(ticket.id) || 0).promotion?.name }} applied!</span>
                                    </div>
                                </div>

                                <div
                                    class="mt-3 flex w-full flex-row items-center justify-between gap-4 sm:mt-0 sm:ml-4 sm:w-auto sm:flex-col sm:items-end"
                                >
                                    <div class="flex flex-col items-end">
                                        <span class="text-[18px] whitespace-nowrap text-[#777777]">
                                            {{ (ticket.price || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
                                            THB
                                        </span>
                                        <span
                                            v-if="
                                                ticketCounts.get(ticket.id) && getBestPromotion(ticket, ticketCounts.get(ticket.id) || 0).discount > 0
                                            "
                                            class="text-[12px] text-green-600"
                                        >
                                            Save
                                            {{
                                                getBestPromotion(ticket, ticketCounts.get(ticket.id) || 0).discount.toLocaleString('en-US', {
                                                    minimumFractionDigits: 2,
                                                    maximumFractionDigits: 2,
                                                })
                                            }}
                                            THB
                                        </span>
                                    </div>
                                    <Stepper
                                        :modelValue="ticketCounts.get(ticket.id) || 0"
                                        @update:modelValue="(newQty) => updateTicketCount(ticket.id, newQty)"
                                        :min="0"
                                        :max="getMaxQuantityForTicket(ticket)"
                                    />
                                </div>
                            </div>
                        </Card>
                    </div>
                    <div>
                        <Card>
                            <div class="flex flex-col gap-6">
                                <span class="text-[28px]">คำถามจากผู้จัด | Questions from the Organizers</span>
                                <OrganizerQuestionForm :questions="questions" v-model="organizerResponses" :errors="organizerErrors" />
                            </div>
                        </Card>
                    </div>
                </div>
            </div>

            <!-- Mobile register button at bottom -->
            <Transition
                enter-active-class="transition-all duration-300 ease-out"
                enter-from-class="transform translate-y-full opacity-0 scale-95"
                enter-to-class="transform translate-y-0 opacity-100 scale-100"
                leave-active-class="transition-all duration-200 ease-in"
                leave-from-class="transform translate-y-0 opacity-100"
                leave-to-class="transform translate-y-full opacity-0"
                mode="out-in"
            >
                <div
                    v-if="canCheckout && !processing"
                    class="fixed right-0 bottom-0 left-0 z-50 rounded-t-3xl border-t border-gray-200 bg-white p-4 md:hidden"
                    style="animation: slideInBounce 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55) forwards"
                >
                    <Button
                        class="flex w-full justify-center rounded-[15px] text-[24px] font-bold text-white shadow-lg bg-eventlink"
                        size="lg"
                        @click="handleCheckout"
                    >
                        Register and Pay
                    </Button>
                </div>
            </Transition>
        </div>
    </BizSeedLayout>
</template>

<style scoped>
@keyframes slideInBounce {
    0% {
        transform: translateY(100%) scale(0.95);
        opacity: 0;
    }
    60% {
        transform: translateY(-10px) scale(1.02);
        opacity: 1;
    }
    80% {
        transform: translateY(5px) scale(0.98);
    }
    100% {
        transform: translateY(0) scale(1);
        opacity: 1;
    }
}
</style>
