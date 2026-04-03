<script setup lang="ts">
import BaseModal from '@/components/ui/Modal/BaseModal.vue';
import { Icon } from '@iconify/vue';
import { ref } from 'vue';

interface Props {
    imageUrl: string;
    alt?: string;
}

withDefaults(defineProps<Props>(), {
    alt: 'Banner Image',
});

const isOpen = ref(false);

const openModal = () => {
    isOpen.value = true;
};

const closeModal = () => {
    isOpen.value = false;
};
</script>

<template>
    <!-- Trigger -->
    <div class="group relative cursor-pointer overflow-hidden transition-all duration-300 hover:shadow-lg" @click="openModal">
        <slot />
        <!-- Hover overlay with zoom icon -->
        <div
            class="absolute inset-0 flex items-center justify-center bg-black/40 opacity-0 transition-opacity duration-300 group-hover:opacity-100"
        >
            <Icon icon="material-symbols:zoom-in" class="size-12 text-white drop-shadow-lg" />
        </div>
    </div>

    <!-- Modal -->
    <BaseModal
        v-model:open="isOpen"
        title="Image Preview"
        size="full"
        :show-close="false"
        content-class="bg-transparent border-none shadow-none !max-w-none w-auto"
        body-class="p-0"
        overlay-class="bg-black/80 backdrop-blur-sm"
    >
        <template #default="{ close }">
            <div class="relative mx-auto flex h-[98vh] w-[98vw] items-center justify-center p-2 md:p-4">
                <img
                    :src="imageUrl"
                    :alt="alt"
                    class="h-auto w-[98vh] max-w-none rotate-90 rounded-lg object-contain shadow-2xl sm:h-full sm:w-full sm:max-w-full sm:rotate-0"
                />
                <!-- Close button -->
                <button
                    type="button"
                    class="absolute -top-12 -right-12 flex size-10 items-center justify-center rounded-full bg-white/90 text-gray-900 opacity-90 transition-all hover:bg-white hover:opacity-100 focus:outline-hidden focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-black/50 sm:-top-14 sm:-right-14 sm:size-12"
                    aria-label="Close image modal"
                    @click="close"
                >
                    <Icon icon="material-symbols:close" class="size-6 sm:size-7" />
                </button>
            </div>
        </template>
    </BaseModal>
</template>
