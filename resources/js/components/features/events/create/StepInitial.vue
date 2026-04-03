<script setup lang="ts">
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import Select from '@/components/ui/Select.vue';
import type { CreateEventForm, EventsPageOrganization } from '@/types';

interface Props {
    modelValue: CreateEventForm;
    organizations: EventsPageOrganization[];
    errors?: Record<string, string>;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    'update:modelValue': [value: CreateEventForm];
}>();

const update = (field: keyof CreateEventForm, value: any) => {
    emit('update:modelValue', { ...props.modelValue, [field]: value });
};

const organizationOptions = props.organizations.map((org) => ({
    label: org.name,
    value: org.id,
}));

const languageOptions = [
    { label: 'English', value: 'en' },
    { label: 'Thai', value: 'th' },
];
</script>

<template>
    <div class="flex flex-col items-center gap-6">
        <div class="py-[40px]">
            <h2 class="bg-eventlink bg-clip-text text-center text-[44px] font-medium text-transparent">Create a new event</h2>
        </div>

        <div class="flex w-[500px] flex-col gap-5 pb-[100px]">
            <!-- Event Name -->
            <div class="flex flex-col gap-1.5">
                <Label class="text-[18px] font-normal text-black">Event Name</Label>
                <Input size="xl" :model-value="modelValue.name" placeholder="Enter event name" @update:model-value="update('name', $event)" />
                <span v-if="errors?.name" class="text-xs text-red-500">{{ errors.name }}</span>
            </div>

            <!-- Organization + Language side by side -->
            <div class="flex flex-row gap-4">
                <div class="flex-1">
                    <Select
                        :model-value="modelValue.organization_id"
                        placeholder="Select Organization"
                        :items="organizationOptions"
                        value-key="value"
                        class="w-full"
                        label-key="label"
                        @update:model-value="update('organization_id', $event)"
                    />
                </div>

                <div class="flex-1">
                    <Select
                        :model-value="modelValue.language"
                        placeholder="Select Event Core Language"
                        :items="languageOptions"
                        value-key="value"
                        class="w-full"
                        label-key="label"
                        @update:model-value="update('language', $event)"
                    />
                </div>
            </div>
        </div>
    </div>
</template>
