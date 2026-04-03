<script setup lang="ts">
import DotPagination from '@/components/shared/forms/DotPagination.vue';
import Button from '@/components/ui/Button.vue';
import DateInputGroup from '@/components/ui/DateInputGroup.vue';
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import LocationAutocomplete from '@/components/ui/LocationAutocomplete.vue';
import ToggleButtonGroup from '@/components/ui/ToggleButtonGroup.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps<{
    positionData?: {
        job_title?: string;
        organization?: string;
        based_location?: string;
        gender?: string;
        birthday?: string;
    };
}>();

const genderOptions = [
    { value: 'Male', label: 'Male' },
    { value: 'Female', label: 'Female' },
    { value: 'LGBTQ+', label: 'LGBTQ+' },
    { value: 'Prefer not to say', label: 'Prefer not to say' },
];

const form = useForm({
    job_title: props.positionData?.job_title ?? '',
    organization: props.positionData?.organization ?? '',
    based_location: props.positionData?.based_location ?? '',
    gender: props.positionData?.gender ?? null,
    birthday: props.positionData?.birthday ?? null,
});

const birthdayValid = ref(true);

const isFormValid = computed(() => {
    return (
        form.job_title?.trim() !== '' &&
        form.gender !== null &&
        birthdayValid.value &&
        form.organization?.trim() !== '' &&
        form.based_location?.trim() !== ''
    );
});

const handleBack = () => {
    router.visit('/onboarding');
};

const handleContinue = () => {
    form.post('/onboarding/position', {
        preserveScroll: true,
    });
};
</script>

<template>
    <AuthLayout>
        <Transition
            appear
            enter-active-class="transition ease-out duration-300"
            enter-from-class="opacity-0 scale-[0.98]"
            enter-to-class="opacity-100 scale-100"
        >
            <div
                class="m-4 flex min-h-[680px] flex-col gap-4 rounded-[20px] bg-white p-4 shadow-lg md:m-0 md:w-[1020px] md:max-w-[1020px] md:gap-6 md:p-8"
            >
                <!-- Dot Pagination -->
                <DotPagination :current-step="2" :total-steps="3" />

                <!-- Header -->
                <div class="mt-8 text-center md:mt-10">
                    <p class="text-sm font-light text-black md:text-[18px]">Who are you to the world?</p>
                    <h2 class="text-xl font-semibold text-black md:text-[28px]">Present yourself to new connections</h2>
                </div>

                <!-- Form Content -->
                <div class="flex flex-1 items-center justify-center">
                    <div class="flex flex-col items-center gap-[20px] md:flex-row md:items-start">
                        <!-- Left Column: Job Info -->
                        <div class="flex w-full flex-col gap-[10px] md:w-[339px]">
                            <!-- Job Title -->
                            <div class="flex flex-col space-y-[5px]">
                                <Label for="jobTitle" class="text-lg font-semibold md:text-[18px]">Job Title</Label
                                >
                                <Input v-model="form.job_title" placeholder="Co-Founder and CEO" size="md" />
                                <span v-if="form.errors.job_title" class="text-xs text-red-500">{{ form.errors.job_title }}</span>
                            </div>

                            <!-- Organization -->
                            <div class="flex flex-col space-y-[5px]">
                                <Label for="organization" class="text-lg font-semibold md:text-[18px]">Organization</Label>
                                <Input v-model="form.organization" placeholder="Name of company, school, institution" size="md" />
                                <span v-if="form.errors.organization" class="text-xs text-red-500">{{ form.errors.organization }}</span>
                            </div>

                            <!-- Based Location -->
                            <div class="flex flex-col space-y-[5px]">
                                <Label for="basedLocation" class="text-lg font-semibold md:text-[18px]">Based Location</Label>
                                <LocationAutocomplete v-model="form.based_location" placeholder="Search for a city..." />
                                <span v-if="form.errors.based_location" class="text-xs text-red-500">{{ form.errors.based_location }}</span>
                            </div>
                        </div>

                        <!-- Right Column: Gender & Birthdate -->
                        <div class="flex w-full flex-col gap-[10px] md:w-auto">
                            <!-- Gender -->
                            <div class="flex flex-col space-y-[5px]">
                                <Label class="text-lg font-semibold md:text-[18px]">Gender</Label>
                                <ToggleButtonGroup v-model="form.gender" :options="genderOptions" name="gender" :error="form.errors.gender" />
                            </div>

                            <!-- Birthdate -->
                            <div class="flex flex-col space-y-[5px]">
                                <Label class="text-lg font-semibold md:text-[18px]">Birthdate</Label>
                                <DateInputGroup v-model="form.birthday" v-model:is-valid="birthdayValid" :error="form.errors.birthday" />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Navigation Buttons -->
                <div class="flex items-center justify-between">
                    <Button variant="ghost" size="lg" class="text-[#323232]" @click="handleBack">Back</Button>
                    <Button
                        variant="primary"
                        size="lg"
                        class="bg-accent text-gray-900"
                        :loading="form.processing"
                        :disabled="form.processing || !isFormValid"
                        @click="handleContinue"
                    >
                        Continue
                    </Button>
                </div>
            </div>
        </Transition>
    </AuthLayout>
</template>
