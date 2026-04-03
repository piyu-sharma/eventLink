<script setup lang="ts">
import { Icon } from '@iconify/vue';

interface Folder {
    name: string;
    link: string;
}

interface Props {
    folders?: Folder[];
}

const props = withDefaults(defineProps<Props>(), {
    folders: () => [
        { name: 'SCHEDULES', link: '#' },
        { name: 'BUDGETING', link: '#' },
        { name: 'VENUE', link: '#' },
        { name: 'LEGAL', link: '#' },
    ],
});
</script>

<template>
    <div class="flex flex-col rounded-[20px] bg-white p-5 shadow-[0px_5px_15px_0px_rgba(0,0,0,0.1)]">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <h2 class="text-[28px] font-bold text-black">Team Drive</h2>
            <Icon icon="mdi:open-in-new" class="h-7 w-7 cursor-pointer text-[#323232] transition-opacity hover:opacity-70" />
        </div>

        <!-- Folders Grid -->
        <div class="mt-4 flex items-start gap-5">
            <div
                v-for="folder in props.folders"
                :key="folder.name"
                class="flex w-[88px] cursor-pointer flex-col items-center justify-center transition-opacity hover:opacity-80"
            >
                <div class="flex h-[88px] w-[88px] items-center justify-center">
                    <Icon icon="mdi:folder-open" class="h-[68px] w-[80px] text-primary" />
                </div>
                <span class="mt-1 text-center text-xs font-medium uppercase tracking-wide text-black">
                    {{ folder.name }}
                </span>
            </div>
        </div>
    </div>
</template>
