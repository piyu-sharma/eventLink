<script setup lang="ts">
import { cn } from '@/lib/utils';
import { TaskStatus } from '@/types/task';
import type { ClassValue } from 'clsx';
import { computed } from 'vue';

interface Props {
    status: TaskStatus;
    class?: ClassValue;
}

const props = defineProps<Props>();

// Approver-specific status labels
// Per remark.png:
// - Waiting for Approval >> For Review (Done in Member's)
// - Requesting Revision >> Revising (Revising in Member's)
// - Approved >> Approved (Approved in Member's)
const statusConfig: Record<string, { classes: string; label: string }> = {
    'for_review': {
        classes: 'bg-status-waiting text-white',
        label: 'For Review',
    },
    [TaskStatus.Revise]: {
        classes: 'bg-status-revise text-white',
        label: 'Revising',
    },
    [TaskStatus.Doing]: {
        classes: 'bg-status-doing text-white',
        label: 'Doing',
    },
    [TaskStatus.Waiting]: {
        classes: 'bg-status-waiting text-white',
        label: 'For Review',
    },
    [TaskStatus.Done]: {
        classes: 'bg-status-done text-white',
        label: 'Completed',
    },
    [TaskStatus.Approved]: {
        classes: 'bg-transparent text-status-approved border border-status-approved',
        label: 'Approved',
    },
    [TaskStatus.Cancelled]: {
        classes: 'bg-transparent text-status-cancelled border border-status-cancelled',
        label: 'Cancelled',
    },
};

const config = computed(() => {
    const statusKey = typeof props.status === 'string' ? props.status.toLowerCase() : props.status;
    return statusConfig[statusKey] || statusConfig[TaskStatus.Waiting];
});

const badgeClass = computed(() =>
    cn(
        'inline-flex h-[22px] w-[80px] items-center justify-center rounded-[18px] px-[10px] py-[5px] text-[12px] font-medium',
        config.value.classes,
        props.class,
    ),
);
</script>

<template>
    <span :class="badgeClass">{{ config.label }}</span>
</template>
