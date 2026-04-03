<script setup lang="ts">
interface Tab {
    id: string;
    label: string;
}

interface Props {
    tabs: Tab[];
    activeTab: string;
}

interface Emits {
    (e: 'update:activeTab', tabId: string): void;
}

const props = defineProps<Props>();
const emit = defineEmits<Emits>();

const handleTabClick = (tabId: string) => {
    emit('update:activeTab', tabId);
};
</script>

<template>
    <div class="flex gap-[5px]">
        <button
            v-for="tab in tabs"
            :key="tab.id"
            :class="[
                'flex h-[28px] min-w-[100px] items-center justify-center whitespace-nowrap rounded-tl-[10px] rounded-tr-[10px] px-[12px] py-[5px] text-[16px] font-medium text-white transition-all',
                activeTab === tab.id
                    ? 'bg-primary shadow-md'
                    : 'bg-[#B9B8C6] hover:bg-[#a09faf] hover:opacity-90 cursor-pointer',
            ]"
            @click="handleTabClick(tab.id)"
        >
            {{ tab.label }}
        </button>
    </div>
</template>
