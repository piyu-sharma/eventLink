<script setup lang="ts">
import Card from '@/components/ui/Card.vue';
import { Icon } from '@iconify/vue';

interface Announcement {
    title: string;
    audience: string;
    timestamp: string;
    attachments: number;
    comments: number;
    author: string;
}

defineProps<{
    announcements: Announcement[];
}>();
</script>

<template>
    <Card>
        <div class="flex h-[42px] w-full items-center justify-between rounded-[10px] bg-[#4B2976] px-[10px] py-[10px]">
            <span class="text-[18px] font-normal text-white">Announcements</span>
            <UButton class="flex items-center gap-[5px] rounded-[6px] bg-white/20 px-[10px] py-[1px]">
                <span class="text-[16px] font-normal text-white">Create New</span>
                <Icon icon="mdi:plus" class="text-white" />
            </UButton>
        </div>
        <div class="flex w-full flex-col items-start px-[10px] py-[10px]">
            <div class="flex w-full items-center justify-between">
                <span class="text-sm text-[#777]">Sort by: Recent</span>
                <span class="text-sm text-[#777]">View All ({{ announcements.length }})</span>
            </div>
            <div class="py-[10px]">
                <div
                    v-for="(announcement, index) in announcements"
                    :key="index"
                    class="relative flex w-full items-start gap-[10px] bg-white py-[10px] pb-[10px] before:absolute before:top-0 before:right-[-20px] before:left-[-20px] before:border-t before:border-[#F8F8F8]"
                >
                    <div class="flex flex-1 flex-col items-start justify-center gap-[10px]">
                        <div class="flex w-full items-center gap-[15px]">
                            <div class="flex h-11 w-11 items-center justify-center rounded-[25px] bg-[#EAE081] p-[10px]">
                                <Icon icon="mdi:bell" class="h-[22px] w-[22px] text-[#A69C37]" />
                            </div>
                            <div class="flex w-full flex-col items-start gap-1">
                                <p class="w-full text-base leading-[17px] text-[#0D0B2B]">
                                    {{ announcement.title }}
                                </p>
                            </div>
                        </div>
                        <div class="flex h-[17px] w-full flex-col items-start justify-between">
                            <div class="flex w-full items-start gap-1 rounded-[20px] bg-[#F8F8F8] px-[5px]">
                                <div class="flex flex-1 items-center justify-between">
                                    <span class="w-36 text-sm leading-[17px] font-light text-[#777]">{{ announcement.audience }}</span>
                                    <span class="w-36 text-sm leading-[17px] font-light text-[#777]">{{ announcement.timestamp }}</span>
                                    <div class="flex items-center gap-[10px]">
                                        <div class="flex items-center gap-[5px]">
                                            <Icon icon="mdi:attachment" class="h-[18px] w-[18px] text-[#777]" />
                                            <span class="text-sm leading-[17px] font-light text-[#777]">{{ announcement.attachments }}</span>
                                        </div>
                                        <div class="flex items-center gap-[5px]">
                                            <Icon icon="mdi:comment-text-outline" class="h-[14px] w-[14px] text-[#777]" />
                                            <span class="text-sm leading-[17px] font-light text-[#777]">{{ announcement.comments }}</span>
                                        </div>
                                    </div>
                                    <span class="w-36 text-right text-sm leading-[17px] font-light text-[#777]">by {{ announcement.author }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </Card>
</template>
