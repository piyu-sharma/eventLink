<script setup lang="ts">
import EventController from '@/actions/App/Http/Controllers/EventController';
import StepDates from '@/components/features/events/create/StepDates.vue';
import StepDescription from '@/components/features/events/create/StepDescription.vue';
import StepInitial from '@/components/features/events/create/StepInitial.vue';
import StepInvolvement from '@/components/features/events/create/StepInvolvement.vue';
import StepLocation from '@/components/features/events/create/StepLocation.vue';
import StepMeasures from '@/components/features/events/create/StepMeasures.vue';
import DotPagination from '@/components/shared/forms/DotPagination.vue';
import Button from '@/components/ui/Button.vue';
import BaseModal from '@/components/ui/Modal/BaseModal.vue';
import type { CreateEventForm, EventMeasureInput, EventsPageOrganization, Kpi } from '@/types';
import { router } from '@inertiajs/vue3';
import { computed, reactive, ref, watch } from 'vue';

interface Props {
    open: boolean;
    organizations: EventsPageOrganization[];
    kpis: Kpi[];
    defaultOrganizationId?: string | number;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    success: [];
}>();

const initialFormState: CreateEventForm = {
    organization_id: '',
    name: '',
    language: '',
    description: '',
    involvement_types: [],
    start_date: '',
    end_date: '',
    venue_type: '',
    capacity: null,
    location_details: '',
    location: { latitude: null, longitude: null, address: '' },
    measures: [],
};

const formData = reactive<CreateEventForm>({ ...initialFormState });

if (props.defaultOrganizationId) {
    formData.organization_id = String(props.defaultOrganizationId);
}

const currentStep = ref(0);
const submitting = ref(false);
const serverErrors = ref<Record<string, string>>({});

const resetForm = () => {
    Object.assign(formData, {
        ...initialFormState,
        organization_id: props.defaultOrganizationId ? String(props.defaultOrganizationId) : '',
        involvement_types: [],
        location: { latitude: null, longitude: null, address: '' },
        measures: [],
    });
    currentStep.value = 0;
    serverErrors.value = {};
    submitting.value = false;
};

watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) {
            resetForm();
        }
    },
);

const canContinue = computed(() => {
    switch (currentStep.value) {
        case 0:
            return formData.name.trim() !== '' && formData.organization_id !== '';
        case 1:
            return formData.description.trim() !== '';
        case 2:
            return true;
        case 3:
            if (!formData.start_date || !formData.end_date) return false;
            return new Date(formData.end_date) >= new Date(formData.start_date);
        case 4:
            return true;
        case 5: {
            if (formData.measures.length === 0) return true;
            return formData.measures.every((m: EventMeasureInput) => m.target_value != null && m.target_value > 0 && m.kpi_id && m.kpi_unit_id);
        }
        default:
            return false;
    }
});

const goNext = () => {
    if (currentStep.value < 5 && canContinue.value) {
        currentStep.value++;
    }
};

const goBack = () => {
    if (currentStep.value > 0) {
        currentStep.value--;
    }
};

const errorFieldToStep: Record<string, number> = {
    organization_id: 0,
    name: 0,
    language: 0,
    description: 1,
    involvement_types: 2,
    start_date: 3,
    end_date: 3,
    venue_type: 4,
    capacity: 4,
    location_details: 4,
    location: 4,
    measures: 5,
};

const navigateToFirstErrorStep = (errors: Record<string, string>) => {
    let earliest = 5;
    for (const key of Object.keys(errors)) {
        const baseKey = key.split('.')[0];
        const step = errorFieldToStep[baseKey];
        if (step !== undefined && step < earliest) {
            earliest = step;
        }
    }
    currentStep.value = earliest;
};

const currentStepErrors = computed(() => {
    const errors = serverErrors.value;
    if (Object.keys(errors).length === 0) return [];

    return Object.entries(errors)
        .filter(([key]) => {
            const baseKey = key.split('.')[0];
            return errorFieldToStep[baseKey] === currentStep.value;
        })
        .map(([, message]) => message);
});

const closeModal = () => {
    emit('update:open', false);
};

const submitEvent = () => {
    if (!canContinue.value || submitting.value) return;

    submitting.value = true;
    serverErrors.value = {};

    const measures = formData.measures.filter((m: EventMeasureInput) => m.target_value != null && m.kpi_id && m.kpi_unit_id);

    const location = formData.location.latitude != null && formData.location.longitude != null ? formData.location : null;

    router.post(
        EventController.store.url(),
        {
            organization_id: formData.organization_id,
            name: formData.name,
            language: formData.language || null,
            description: formData.description || null,
            involvement_types: formData.involvement_types.length > 0 ? formData.involvement_types : null,
            start_date: formData.start_date,
            end_date: formData.end_date,
            venue_type: formData.venue_type || null,
            capacity: formData.capacity,
            location_details: formData.location_details || null,
            location,
            measures: measures.length > 0 ? measures : null,
        },
        {
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => {
                submitting.value = false;
                emit('update:open', false);
                emit('success');
            },
            onError: (errors) => {
                submitting.value = false;
                serverErrors.value = errors;
                navigateToFirstErrorStep(errors);
            },
        },
    );
};
</script>

<template>
    <BaseModal :open="open" size="4xl" :show-close="false" @update:open="emit('update:open', $event)">
        <!-- Dot pagination (steps 1-5) -->
        <div v-if="currentStep >= 1" class="mt-8">
            <DotPagination :total-steps="5" :current-step="currentStep" differentiate :dot-size="5" />
        </div>

        <!-- Step Components -->
        <StepInitial
            v-if="currentStep === 0"
            :model-value="formData"
            @update:model-value="Object.assign(formData, $event)"
            :organizations="organizations"
            :errors="serverErrors"
        />

        <StepDescription v-if="currentStep === 1" v-model:description="formData.description" />

        <StepInvolvement v-if="currentStep === 2" v-model="formData.involvement_types" />

        <StepDates v-if="currentStep === 3" v-model:start-date="formData.start_date" v-model:end-date="formData.end_date" :errors="serverErrors" />

        <StepLocation v-if="currentStep === 4" :model-value="formData" @update:model-value="Object.assign(formData, $event)" />

        <StepMeasures v-if="currentStep === 5" v-model="formData.measures" :kpis="kpis" />

        <!-- Server errors for the current step -->
        <div v-if="currentStepErrors.length > 0" class="mt-4 flex flex-col gap-1">
            <p v-for="msg in currentStepErrors" :key="msg" class="text-xs text-red-500">
                {{ msg }}
            </p>
        </div>

        <!-- Footer: Navigation buttons -->
        <template #footer>
            <Button v-if="currentStep === 0" variant="ghost" class="text-[#323232]" @click="closeModal"> Cancel </Button>
            <Button v-else variant="ghost" class="text-[#323232]" @click="goBack"> Back </Button>

            <Button v-if="currentStep < 5" variant="primary" class="bg-eventlink" :disabled="!canContinue" @click="goNext"> Continue </Button>
            <Button v-else variant="primary" class="bg-eventlink" :disabled="!canContinue" :loading="submitting" @click="submitEvent"> Create Event </Button>
        </template>
    </BaseModal>
</template>
