<script setup lang="ts">
import { computed } from 'vue';

interface Props {
    label: string;
    description: string;
    ctaText?: string;
    disabled?: boolean;
    route?: string;
    variant?: 'large' | 'small' | 'image';
    showButton?: boolean;
    backgroundImage?: string;
    overlayOpacity?: number;
}

const props = withDefaults(defineProps<Props>(), {
    disabled: false,
    variant: 'small',
    showButton: false,
    overlayOpacity: 0.5,
});

const emit = defineEmits<{
    click: [];
}>();

const handleClick = () => {
    if (!props.disabled) {
        emit('click');
    }
};

const variantClasses = computed(() => {
    if (props.variant === 'large') {
        return 'h-[433px]';
    }
    if (props.variant === 'image') {
        return 'h-[288px]';
    }
    return 'py-[20px]';
});

const labelClasses = computed(() => {
    if (props.variant === 'large') return 'text-[44px] font-bold';
    if (props.variant === 'image') return 'text-[28px] font-normal';
    return 'text-[32px] font-medium';
});

const descriptionClasses = computed(() => {
    if (props.variant === 'large') return 'text-[28px]';
    if (props.variant === 'image') return 'text-[16px]';
    return 'text-[16px]';
});
</script>

<template>
    <div
        :class="[
            'portal-card relative overflow-hidden rounded-[20px] transition-all duration-300',
            variant !== 'image' && 'bg-[#EFF6FF]/10 shadow-[0px_5px_15px_0px_rgba(0,0,0,0.1)]',
            variantClasses,
            disabled ? 'opacity-60' : 'group cursor-pointer hover:bg-[#EFF6FF]/20',
        ]"
        @click="handleClick"
    >
        <!-- Background Image (for image variant) -->
        <template v-if="variant === 'image' && backgroundImage">
            <img
                :src="backgroundImage"
                alt=""
                class="absolute inset-0 h-full w-full object-cover opacity-90 rounded-[20px]"
            />
            <div
                class="absolute inset-0 rounded-[20px]"
                :style="{ backgroundColor: `rgba(0, 0, 0, ${overlayOpacity})` }"
            />
        </template>

        <!-- Content -->
        <div class="relative z-10 flex h-full flex-col items-center justify-center gap-[10px] text-center">
            <h2 :class="[labelClasses, 'text-white']">
                {{ label }}
            </h2>

            <!-- CTA Button for image variant -->
            <div
                v-if="variant === 'image' && ctaText"
                class="rounded-[10px] bg-[rgba(239,246,255,0.2)] px-[10px] py-[5px]"
            >
                <span class="text-[16px] font-normal text-white">{{ ctaText }}</span>
            </div>

            <!-- Description for non-image variants -->
            <p v-if="variant !== 'image'" :class="[descriptionClasses, 'text-white leading-[17px]']">
                {{ description }}
            </p>
        </div>
    </div>
</template>

<style scoped>
.portal-card {
    backdrop-filter: blur(10px);
}
</style>
