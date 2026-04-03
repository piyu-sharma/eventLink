<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import { Icon } from '@iconify/vue';

interface Props {
    icon: string;
    title: string;
    description: string;
    actionLabel?: string;
    iconClass?: string;
}

const props = withDefaults(defineProps<Props>(), {
    iconClass: 'text-gray-300',
});

const emit = defineEmits<{
    action: [];
}>();
</script>

<template>
    <div class="flex flex-col items-center justify-center py-16">
        <Icon :icon="icon" :class="['mb-4 h-16 w-16', iconClass]" />
        <h2 class="mb-2 text-xl font-semibold text-gray-900">{{ title }}</h2>
        <p class="mb-6 text-center text-gray-500">{{ description }}</p>
        <slot name="action">
            <Button v-if="actionLabel" variant="primary" class="bg-eventlink" @click="emit('action')">
                {{ actionLabel }}
            </Button>
        </slot>
    </div>
</template>
