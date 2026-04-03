<script setup lang="ts">
import { Icon } from '@iconify/vue';
import { computed } from 'vue';

interface Step {
    title: string;
    description: string;
}

interface Props {
    /** 0-indexed count of how many steps are completed */
    currentStep?: number;
    /** If true, the entire component is hidden */
    dismissed?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    currentStep: 2,
    dismissed: false,
});

const steps: Step[] = [
    {
        title: 'Step 1: Invite teams & partners to collab',
        description:
            'Invite your internal team and external organizations to work in this event workspace.',
    },
    {
        title: 'Step 2: Recruit & onboard trusted crew',
        description:
            'Find and assign crew based on verified roles, ratings, and event history.',
    },
    {
        title: 'Step 3: Generate event website & agenda',
        description:
            'Create a complete event website and agenda automatically from your event data.',
    },
    {
        title: 'Step 4: Set up ticketing, SEO, & start selling',
        description:
            'Connect your bank account, enable SEO, and open ticket sales directly on your site.',
    },
];

const nextStepLabel = computed(() => props.currentStep + 1);
</script>

<template>
    <div
        v-if="!dismissed"
        class="w-full rounded-[20px] bg-white p-5 shadow-[0px_5px_15px_0px_rgba(0,0,0,0.1)]"
        role="region"
        aria-label="Onboarding progress"
    >
        <!-- Title -->
        <h2 class="mb-6 text-base font-bold text-gray-900">
            Bring your event to success with 4 easy steps
        </h2>

        <!-- Progress bar with checkpoints -->
        <div class="relative mb-6 flex items-center justify-between px-4">
            <!-- Background line (gray) -->
            <div
                class="absolute top-1/2 right-4 left-4 h-[3px] -translate-y-1/2 bg-[#D9D9D9]"
                aria-hidden="true"
            />

            <!-- Progress line (purple, up to current step) -->
            <div
                class="absolute top-1/2 left-4 h-[3px] -translate-y-1/2 bg-[#4b2976]"
                :style="{
                    width:
                        currentStep >= steps.length
                            ? '100%'
                            : currentStep <= 0
                              ? '0%'
                              : `${(currentStep / (steps.length - 1)) * 100}%`,
                }"
                aria-hidden="true"
            />

            <!-- Step circles -->
            <div
                v-for="(step, index) in steps"
                :key="index"
                class="relative z-10 flex h-8 w-8 shrink-0 items-center justify-center rounded-full"
                :class="
                    index < currentStep
                        ? 'bg-[#4b2976]'
                        : 'bg-[#D9D9D9]'
                "
                :aria-label="`Step ${index + 1}: ${index < currentStep ? 'Completed' : 'Incomplete'}`"
            >
                <Icon
                    icon="mdi:check"
                    class="text-white"
                    width="18"
                    height="18"
                    aria-hidden="true"
                />
            </div>
        </div>

        <!-- Step descriptions -->
        <div class="mb-6 grid grid-cols-4 gap-4 px-0">
            <div
                v-for="(step, index) in steps"
                :key="index"
                class="flex flex-col gap-1"
            >
                <p
                    class="text-sm font-semibold"
                    :class="
                        index < currentStep
                            ? 'text-gray-900'
                            : 'text-gray-400'
                    "
                >
                    {{ step.title }}
                </p>
                <p
                    class="text-xs leading-relaxed"
                    :class="
                        index < currentStep
                            ? 'text-gray-600'
                            : 'text-gray-400'
                    "
                >
                    {{ step.description }}
                </p>
            </div>
        </div>

        <!-- Footer actions -->
        <div class="flex items-center justify-end gap-4">
            <button
                type="button"
                class="cursor-pointer text-sm text-gray-400 underline underline-offset-2 hover:text-gray-600"
            >
                Ignore
            </button>
            <button
                type="button"
                class="cursor-pointer rounded-full bg-[#77cbdb] px-5 py-2 text-sm font-semibold text-white transition-all duration-200 hover:brightness-95 active:scale-[0.97]"
            >
                Help me complete Step {{ nextStepLabel }}!
            </button>
        </div>
    </div>
</template>
