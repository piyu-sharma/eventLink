<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';

interface Props {
    targetDate: string | Date;
    reminderText?: string;
}

const props = withDefaults(defineProps<Props>(), {
    reminderText: 'Sign up before the event starts!',
});

const currentTime = ref(Date.now());
let intervalId: number | null = null;

const timeRemaining = computed(() => {
    const target = typeof props.targetDate === 'string' ? new Date(props.targetDate) : props.targetDate;
    const diff = target.getTime() - currentTime.value;

    if (diff <= 0) {
        return { days: 0, hours: 0, minutes: 0, seconds: 0 };
    }

    const days = Math.floor(diff / (1000 * 60 * 60 * 24));
    const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
    const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
    const seconds = Math.floor((diff % (1000 * 60)) / 1000);

    return { days, hours, minutes, seconds };
});

onMounted(() => {
    intervalId = window.setInterval(() => {
        currentTime.value = Date.now();
    }, 1000);
});

onUnmounted(() => {
    if (intervalId !== null) {
        clearInterval(intervalId);
    }
});
</script>

<template>
    <div class="px-4 py-10 md:px-12 lg:px-60 lg:py-20">
        <div class="flex flex-col gap-12 md:gap-16">
            <div class="flex justify-between gap-2 sm:gap-4">
                <div class="flex flex-col items-center justify-center">
                    <span class="text-[22px] text-[#6F38F1] lg:text-[38px]">{{ timeRemaining.days }}</span>
                    <span class="text-[18px] lg:text-[32px]">Days</span>
                </div>
                <div class="flex flex-col items-center justify-center">
                    <span class="text-[22px] text-[#6F38F1] lg:text-[38px]">{{ timeRemaining.hours }}</span>
                    <span class="text-[18px] lg:text-[32px]">Hours</span>
                </div>
                <div class="flex flex-col items-center justify-center">
                    <span class="text-[22px] text-[#6F38F1] lg:text-[38px]">{{ timeRemaining.minutes }}</span>
                    <span class="text-[18px] lg:text-[32px]">Minutes</span>
                </div>
                <div class="flex flex-col items-center justify-center">
                    <span class="text-[22px] text-[#6F38F1] lg:text-[38px]">{{ timeRemaining.seconds }}</span>
                    <span class="text-[18px] lg:text-[32px]">Seconds</span>
                </div>
            </div>
            <div class="flex justify-center">
                <span class="text-center text-[18px] lg:text-[32px]">{{ reminderText }}</span>
            </div>
        </div>
    </div>
</template>
