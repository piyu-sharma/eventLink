<script setup lang="ts">
import { Icon } from '@iconify/vue';

interface Props {
    alertCount: number;
    message: string;
    linkText: string;
    timestamp: string;
    author: string;
}

defineProps<Props>();
</script>

<template>
    <div class="flex h-[188px] w-[269px] shrink-0 flex-col rounded-[20px] bg-white p-2.5 shadow-[0px_5px_15px_0px_rgba(0,0,0,0.1)]">
        <div class="flex h-full flex-col items-center justify-between">
            <div class="flex w-[232px] flex-col gap-2.5">
                <!-- Header -->
                <div class="flex items-start justify-between">
                    <p class="text-2xl font-medium text-[#CA471E]">
                        {{ alertCount }} New Call Alert
                    </p>
                    <button class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[5px] bg-[#CA471E]">
                        <Icon icon="mdi:launch" class="h-6 w-6 text-white" />
                    </button>
                </div>

                <!-- Message -->
                <p class="text-base text-black">
                    <span>{{ message }}</span>
                    <span class="underline underline-offset-2">{{ linkText }}</span>
                </p>
            </div>

            <!-- Footer -->
            <div class="flex w-[232px] items-end justify-between">
                <span class="text-sm text-[#777]">{{ timestamp }}</span>
                <span class="text-right text-sm text-[#777]">by {{ author }}</span>
            </div>
        </div>
    </div>
</template>
