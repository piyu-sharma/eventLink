<script setup lang="ts">
import Card from '@/components/ui/Card.vue';
import { Icon } from '@iconify/vue';

interface Assignment {
    role: string;
    task: string;
    attachments: number;
    comments: number;
    progress: string;
    dueDate: string;
    status: string;
}

defineProps<{
    assignments: Assignment[];
}>();

const getDueDateColor = (status: string) => {
    if (status === 'overdue') return 'text-[#CA471E]';
    if (status === 'warning') return 'text-[#F2B13A]';
    return 'text-[#000]';
};
</script>

<template>
    <Card>
        <div class="flex h-[42px] w-full items-center justify-between rounded-[10px] bg-[#4B2976] px-[10px] py-[10px]">
            <span class="text-[18px] font-normal text-white">Given Assignments</span>
            <UButton class="flex items-center gap-[5px] rounded-[6px] bg-white/20 px-[10px] py-[1px]">
                <span class="text-[16px] font-normal text-white">Create New</span>
                <Icon icon="mdi:plus" class="text-white" />
            </UButton>
        </div>
        <div class="flex w-full flex-col items-start px-[10px] py-[10px]">
            <div class="flex w-full items-center justify-between">
                <span class="text-sm text-[#777]">Sort by: Recent</span>
                <span class="text-sm text-[#777]">View All ({{ assignments.length }})</span>
            </div>
            <div class="w-full py-[10px]">
                <div
                    v-for="(assignment, index) in assignments"
                    :key="index"
                    class="relative flex w-full items-center bg-white py-[10px] before:absolute before:top-0 before:right-[-20px] before:left-[-20px] before:border-t before:border-[#F8F8F8]"
                >
                    <span class="w-[100px] shrink-0 text-base leading-[17px] text-[#0D0B2B]">{{ assignment.role }}</span>
                    <div class="flex flex-1 items-center gap-[10px]">
                        <span class="text-base leading-[17px] text-[#0D0B2B]">{{ assignment.task }}</span>
                        <div class="flex items-center gap-[5px]">
                            <Icon icon="mdi:attachment" class="h-[18px] w-[18px] text-[#777]" />
                            <span class="text-sm leading-[17px] font-light text-[#777]">{{ assignment.attachments }}</span>
                        </div>
                        <div class="flex items-center gap-[5px]">
                            <Icon icon="mdi:comment-text-outline" class="h-[14px] w-[14px] text-[#777]" />
                            <span class="text-sm leading-[17px] font-light text-[#777]">{{ assignment.comments }}</span>
                        </div>
                    </div>
                    <div class="flex w-[110px] shrink-0">
                        <div
                            v-if="assignment.status === 'completed'"
                            class="flex items-center gap-1 rounded-[20px] bg-[#36C1AA] px-[10px] py-[2px]"
                        >
                            <span class="text-sm leading-[17px] font-light text-white">{{ assignment.progress }}</span>
                        </div>
                        <div v-else class="flex items-center gap-1 rounded-[20px] bg-[#C8CDD0] px-[10px] py-[2px]">
                            <span class="text-sm leading-[17px] font-light text-[#0D0B2B]">{{ assignment.progress }}</span>
                        </div>
                    </div>
                    <span class="w-[100px] shrink-0 text-right text-sm font-light" :class="getDueDateColor(assignment.status)">{{
                        assignment.dueDate
                    }}</span>
                </div>
            </div>
        </div>
    </Card>
</template>
