<script setup lang="ts">
import { cn } from '@/lib/utils';

interface Props {
    currentStep: number;
    totalSteps: number;
    differentiate?: boolean;
    dotSize?: number;
    class?: string;
}

const props = withDefaults(defineProps<Props>(), {
    currentStep: 1,
    totalSteps: 3,
    differentiate: false,
    dotSize: 8,
});

const getDotSize = (step: number): number => {
    if (props.differentiate && step === props.currentStep) {
        return props.dotSize + 2;
    }
    return props.dotSize;
};
</script>

<template>
    <div :class="cn('flex items-center justify-center gap-[5px]', props.class)">
        <div
            v-for="step in totalSteps"
            :key="step"
            :class="
                cn(
                    'rounded-full transition-all duration-200',
                    differentiate
                        ? [
                              step === currentStep ? 'bg-eventlink' : '',
                              step < currentStep ? 'bg-[#D9D9D9]' : '',
                              step > currentStep ? 'bg-[#D9D9D9]' : '',
                          ]
                        : [step === currentStep ? 'bg-eventlink' : 'bg-[#D9D9D9]'],
                )
            "
            :style="{
                width: `${getDotSize(step)}px`,
                height: `${getDotSize(step)}px`,
            }"
        />
    </div>
</template>
