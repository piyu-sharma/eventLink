<script setup lang="ts">
import Avatar from '@/components/ui/Avatar.vue';
import { getInitials } from '@/composables/useInitials';
import { Icon } from '@iconify/vue';

interface Props {
    userId?: string;
    name: string;
    title?: string;
    avatar?: string;
    showDivider?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    showDivider: false,
});

const emit = defineEmits<{
    'view-profile': [userId: string];
}>();

const handleViewProfile = () => {
    if (props.userId) {
        emit('view-profile', props.userId);
    }
};
</script>

<template>
    <div class="flex items-center gap-[10px] py-[10px]" :class="{ 'border-t-[0.5px] border-[#B7B7B7]': showDivider }">
        <Avatar :text="getInitials(name)" class="h-[55px] w-[55px]" />
        <div class="flex min-w-0 flex-1 flex-col gap-[2px]">
            <p class="truncate text-[16px] font-medium text-[#0D0B2B]">{{ name }}</p>
            <p v-if="title" class="truncate text-[14px] font-normal text-[#7A7A7A]">{{ title }}</p>
        </div>
        <button
            type="button"
            class="rounded-lg transition-opacity bg-eventlink hover:cursor-pointer hover:opacity-70"
            :disabled="!userId"
            :class="{ 'opacity-50 cursor-not-allowed': !userId }"
            @click="handleViewProfile"
        >
            <Icon icon="mdi:person" class="h-[36px] w-[36px] text-white" />
        </button>
    </div>
</template>
