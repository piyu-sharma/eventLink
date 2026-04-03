<script setup lang="ts">
import ImageModal from '@/components/ui/ImageModal.vue';

interface Props {
    bannerImageUrl: string;
    ctaButtonText?: string;
    ctaHref?: string;
}

withDefaults(defineProps<Props>(), {
    ctaButtonText: 'ลงทะเบียนเพื่อเข้าร่วมงาน',
    ctaHref: '/events/bizseed/ticket',
});
</script>

<template>
    <div class="px-4 py-6 sm:px-8 sm:py-8 md:px-12 lg:px-40 lg:py-10">
        <div class="flex flex-col gap-6">
            <ImageModal :image-url="bannerImageUrl" alt="Event Banner">
                <div class="overflow-hidden rounded-[15px] sm:rounded-[20px]">
                    <img :src="bannerImageUrl" class="object-cover" alt="Event Banner" />
                </div>
            </ImageModal>
            <UButton :ui="{ base: 'bg-[#6F38F1] justify-center rounded-[10px] md:text-[24px] text-[18px]' }" :href="ctaHref">
                {{ ctaButtonText }}
            </UButton>
        </div>
    </div>
</template>
