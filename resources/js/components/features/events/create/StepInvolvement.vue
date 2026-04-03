<script setup lang="ts">
import ToggleButtonGroup from '@/components/ui/ToggleButtonGroup.vue';
import type { InvolvementType } from '@/types';

const modelValue = defineModel<InvolvementType[]>({ default: () => [] });

const involvementOptions = [
    { value: 'visitors', label: 'Visitors' },
    { value: 'external_teams', label: 'External Teams' },
    { value: 'sponsors', label: 'Sponsors' },
    { value: 'speakers', label: 'Speakers' },
    { value: 'in_house_crew', label: 'In-House Crew (onsite staff)' },
    { value: 'external_crew', label: 'External Crew (onsite staff)' },
];
</script>

<template>
    <div class="flex flex-col gap-5">
        <div class="flex flex-col items-center justify-center gap-2 pt-[80px]">
            <p class="font-mediumn text-[22px] text-primary">2.</p>
            <div class="flex flex-col">
                <h2 class="text-[28px] font-normal text-black">Who are involved in this event?</h2>
            </div>
        </div>

        <div class="mt-[20px] mb-[60px] flex justify-center px-[120px]">
            <ToggleButtonGroup
                :model-value="modelValue"
                :options="involvementOptions"
                :multiple="true"
                container-class="justify-center"
                @update:model-value="modelValue = $event as InvolvementType[]"
            />
        </div>
    </div>
</template>
