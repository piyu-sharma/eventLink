<script setup lang="ts">
import { cn } from '@/lib/utils';
import { TaskStage } from '@/types/task';
import type { ClassValue } from 'clsx';
import { computed } from 'vue';

interface Props {
    stage: TaskStage;
    class?: ClassValue;
}

const props = defineProps<Props>();

const stageConfig = {
    [TaskStage.PreEvent]: {
        classes: 'bg-stage-pre',
        label: 'Pre-Event',
    },
    [TaskStage.MidEvent]: {
        classes: 'bg-stage-mid',
        label: 'Mid-Event',
    },
    [TaskStage.PostEvent]: {
        classes: 'bg-stage-post',
        label: 'Post-Event',
    },
};

const config = computed(() => stageConfig[props.stage] || stageConfig[TaskStage.PreEvent]);

const badgeClass = computed(() =>
    cn(
        'inline-flex h-[24px] w-[84px] items-center justify-center rounded-[18px] px-[10px] py-[5px] text-[12px] font-medium text-white',
        config.value.classes,
        props.class,
    ),
);
</script>

<template>
    <span :class="badgeClass">{{ config.label }}</span>
</template>
