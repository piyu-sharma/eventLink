<script setup lang="ts">
import ContactCard from '@/components/shared/display/ContactCard.vue';
import DotPagination from '@/components/shared/forms/DotPagination.vue';
import Button from '@/components/ui/Button.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Icon } from '@iconify/vue';
import { router, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

interface Role {
    name: string;
    requires_verification: boolean;
}

interface ContactLink {
    platform: string;
    url: string;
}

interface DesignProps {
    userData?: {
        full_name?: string;
        display_name?: string;
        avatar_path?: string | null;
        job_title?: string;
        organization?: string;
        based_location?: string;
        roles?: Role[];
        card_variant?: number;
        card_color?: string;
        contactLinks?: ContactLink[];
    };
}

const props = defineProps<DesignProps>();

interface ColorOption {
    id: string;
    name: string;
    value: string;
    gradient: string;
}

const colorOptions: ColorOption[] = [
    {
        id: 'purple',
        name: 'Purple Pink',
        value: '#4B2976',
        gradient: 'linear-gradient(90deg, #4B2976 18%, #B53A70 100%)',
    },
    {
        id: 'blue',
        name: 'Blue',
        value: '#1E40AF',
        gradient: 'linear-gradient(90deg, #1E40AF 18%, #3B82F6 100%)',
    },
    {
        id: 'green',
        name: 'Green',
        value: '#047857',
        gradient: 'linear-gradient(90deg, #047857 18%, #10B981 100%)',
    },
    {
        id: 'orange',
        name: 'Orange',
        value: '#EA580C',
        gradient: 'linear-gradient(90deg, #EA580C 18%, #F97316 100%)',
    },
    {
        id: 'pink',
        name: 'Pink',
        value: '#DB2777',
        gradient: 'linear-gradient(90deg, #DB2777 18%, #EC4899 100%)',
    },
];

const form = useForm({
    selected_variant: props.userData?.card_variant ?? 1,
    selected_color: props.userData?.card_color ?? colorOptions[0].value,
});

const selectedColorGradient = computed(() => {
    const color = colorOptions.find((c) => c.value === form.selected_color);
    return color?.gradient ?? colorOptions[0].gradient;
});

const selectVariant = (variant: number) => {
    form.selected_variant = variant;
    form.clearErrors('selected_variant');
};

const selectColor = (colorValue: string) => {
    form.selected_color = colorValue;
    form.clearErrors('selected_color');
};

const handleBack = () => {
    router.visit('/onboarding/position');
};

const handleCreateAccount = () => {
    form.post('/onboarding/design', {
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
                class="mx-6 my-4 flex min-h-[680px] flex-col gap-4 rounded-[20px] bg-white p-4 shadow-lg md:m-0 md:gap-6 md:p-8 md:w-[1020px] md:max-w-[1020px]"
            >
            <!-- Dot Pagination -->
            <DotPagination :current-step="3" :total-steps="3" />

            <!-- Header -->
            <div class="mt-8 text-center md:mt-10">
                <p class="text-sm font-light text-black md:text-[18px]">Almost there! Add a final touch.</p>
                <h2 class="text-xl font-semibold text-black md:text-[28px]">Choose your design</h2>
            </div>

            <!-- Main Content -->
            <div class="flex flex-1 items-center justify-center w-full">
                <div class="flex w-full max-w-[400px] flex-col items-center justify-center gap-4">
                    <!-- Preview Card -->
                    <ContactCard :user-data="userData" :contact-links="userData?.contactLinks" :color-gradient="selectedColorGradient" :variant="form.selected_variant" />

                    <!-- Selection Options -->
                    <div class="flex justify-between w-full gap-6">
                        <!-- Card Variant Selection -->
                        <div class="flex flex-col gap-3">
                            <div class="flex gap-1">
                                <button
                                    type="button"
                                    class="flex items-center justify-center w-8 h-8 text-lg font-medium transition-all rounded-lg hover:scale-105"
                                    :class="form.selected_variant === 1 ? 'bg-white text-primary border-2 border-accent ring-2 ring-accent ring-offset-2' : 'bg-gray-100 text-[#777777] border-2 border-gray-300'"
                                    @click="selectVariant(1)"
                                >
                                    1
                                </button>
                                <button
                                    type="button"
                                    class="flex items-center justify-center w-8 h-8 text-lg font-medium transition-all rounded-lg hover:scale-105"
                                    :class="form.selected_variant === 2 ? 'bg-white text-primary border-2 border-accent ring-2 ring-accent ring-offset-2' : 'bg-gray-100 text-[#777777] border-2 border-gray-300'"
                                    @click="selectVariant(2)"
                                >
                                    2
                                </button>
                            </div>
                            <span v-if="form.errors.selected_variant" class="font-['Rubik'] text-xs text-danger">{{
                                form.errors.selected_variant
                            }}</span>
                        </div>

                        <!-- Color Selection -->
                        <div class="flex flex-col gap-3">
                            <div class="flex gap-1">
                                <button
                                    v-for="color in colorOptions"
                                    :key="color.id"
                                    type="button"
                                    class="relative w-8 h-8 overflow-hidden transition-all border-2 rounded-lg hover:scale-105"
                                    :class="
                                        form.selected_color === color.value ? 'border-accent ring-2 ring-accent ring-offset-2' : 'border-gray-300'
                                    "
                                    :style="{ background: color.gradient }"
                                    @click="selectColor(color.value)"
                                >
                                    <span v-if="form.selected_color === color.value" class="absolute inset-0 flex items-center justify-center">
                                        <Icon icon="mdi:check-circle" class="text-2xl text-white drop-shadow-lg" />
                                    </span>
                                </button>
                            </div>
                            <span v-if="form.errors.selected_color" class="font-['Rubik'] text-xs text-danger">{{ form.errors.selected_color }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Navigation Buttons -->
            <div class="flex items-center justify-between">
                <Button variant="ghost" size="lg" class="text-[#323232]" @click="handleBack">Back</Button>
                <Button
                    variant="primary"
                    size="lg"
                    class="bg-eventlink"
                    :loading="form.processing"
                    :disabled="form.processing"
                    @click="handleCreateAccount"
                >
                    Create Account
                </Button>
            </div>
        </div>
        </Transition>
    </AuthLayout>
</template>
