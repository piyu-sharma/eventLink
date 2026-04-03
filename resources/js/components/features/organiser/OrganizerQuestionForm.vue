<script setup lang="ts">
import StarRating from '@/components/shared/forms/StarRating.vue';
import Input from '@/components/ui/Input.vue';
import Textarea from '@/components/ui/Textarea.vue';
import Label from '@/components/ui/Label.vue';
import InputError from '@/components/shared/forms/InputError.vue';

interface OrganizerQuestion {
    id: number;
    question_text_en: string;
    question_text_th: string | null;
    field_type: 'text' | 'textarea' | 'radio' | 'checkbox' | 'select' | 'rating' | 'button_group';
    field_options: any;
    validation_rules: any;
    required: boolean;
}

interface Props {
    questions: OrganizerQuestion[];
    modelValue: Record<number, any>;
    errors?: Record<number, string>;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    'update:modelValue': [value: Record<number, any>];
}>();

const updateResponse = (questionId: number, value: any) => {
    const newResponses = { ...props.modelValue };
    newResponses[questionId] = value;
    emit('update:modelValue', newResponses);
};

const toggleCheckbox = (questionId: number, option: string) => {
    const currentValue = props.modelValue[questionId] || [];
    const newValue = currentValue.includes(option) ? currentValue.filter((v: string) => v !== option) : [...currentValue, option];
    updateResponse(questionId, newValue);
};

const getQuestionLabel = (question: OrganizerQuestion): string => {
    if (question.question_text_th && question.question_text_en) {
        return `${question.question_text_th} / ${question.question_text_en}`;
    }
    return question.question_text_th || question.question_text_en;
};

const hasError = (questionId: number): boolean => {
    return !!props.errors?.[questionId];
};

const getError = (questionId: number): string | undefined => {
    return props.errors?.[questionId];
};
</script>

<template>
    <div class="flex flex-col gap-10">
        <div v-for="question in questions" :key="question.id" class="flex flex-col gap-2">
            <!-- Question Label -->
            <Label class="text-[16px] font-medium">
                {{ getQuestionLabel(question) }}
                <span v-if="question.required" class="text-red-500">*</span>
            </Label>

            <!-- Text Input -->
            <Input
                v-if="question.field_type === 'text'"
                :model-value="modelValue[question.id] || ''"
                @update:model-value="updateResponse(question.id, $event)"
                placeholder="Type here."
                class="w-full"
                :class="{ 'border-red-500': hasError(question.id) }"
            />

            <!-- Textarea -->
            <Textarea
                v-else-if="question.field_type === 'textarea'"
                :model-value="modelValue[question.id] || ''"
                @update:model-value="updateResponse(question.id, $event)"
                placeholder="Type here."
                class="w-full"
                :class="{ 'border-red-500': hasError(question.id) }"
                :rows="4"
            />

            <!-- Radio Buttons -->
            <div v-else-if="question.field_type === 'radio'" class="flex flex-wrap gap-3">
                <button
                    v-for="option in question.field_options"
                    :key="option"
                    type="button"
                    @click="updateResponse(question.id, option)"
                    class="flex items-center justify-center px-4 py-2 text-sm transition-all border-2 rounded-lg shadow drop-shadow-md hover:opacity-80"
                    :class="{
                        'bg-white font-bold text-primary border-[#4b2976] ring-2 ring-[#4b2976] ring-offset-2': modelValue[question.id] === option,
                        'bg-transparent text-gray-600 border-gray-300 hover:border-[#4b2976]': modelValue[question.id] !== option,
                        'border-red-500': hasError(question.id),
                    }"
                >
                    <input
                        type="radio"
                        :name="`question-${question.id}`"
                        :value="option"
                        :checked="modelValue[question.id] === option"
                        @change="updateResponse(question.id, option)"
                        class="sr-only"
                    />
                    {{ option }}
                </button>
            </div>

            <!-- Checkboxes -->
            <div v-else-if="question.field_type === 'checkbox'" class="flex flex-wrap gap-3">
                <button
                    v-for="option in question.field_options"
                    :key="option"
                    type="button"
                    @click="toggleCheckbox(question.id, option)"
                    class="flex items-center justify-center px-4 py-2 text-sm transition-all border-2 rounded-lg shadow drop-shadow-md hover:opacity-80"
                    :class="{
                        'bg-white font-bold text-primary border-accent ring-2 ring-accent ring-offset-2': (modelValue[question.id] || []).includes(option),
                        'bg-transparent text-gray-600 border-gray-300': !(modelValue[question.id] || []).includes(option),
                        'border-red-500': hasError(question.id),
                    }"
                >
                    <input
                        type="checkbox"
                        :checked="(modelValue[question.id] || []).includes(option)"
                        @change="toggleCheckbox(question.id, option)"
                        class="sr-only"
                    />
                    {{ option }}
                </button>
            </div>

            <!-- Button Group -->
            <div v-else-if="question.field_type === 'button_group'" class="flex flex-wrap gap-3">
                <button
                    v-for="option in question.field_options"
                    :key="option"
                    type="button"
                    @click="updateResponse(question.id, option)"
                    class="flex items-center justify-center px-4 py-2 text-sm transition-all border-2 rounded-lg shadow drop-shadow-md hover:opacity-80"
                    :class="{
                        'bg-white font-bold text-primary border-[#4b2976] ring-2 ring-[#4b2976] ring-offset-2': modelValue[question.id] === option,
                        'bg-transparent text-gray-600 border-gray-300 hover:border-[#4b2976]': modelValue[question.id] !== option,
                        'border-red-500': hasError(question.id),
                    }"
                >
                    {{ option }}
                </button>
            </div>

            <!-- Rating -->
            <StarRating
                v-else-if="question.field_type === 'rating'"
                :model-value="modelValue[question.id] || 0"
                @update:model-value="updateResponse(question.id, $event)"
                :max="question.field_options?.max || 10"
                :labels="question.field_options?.labels || []"
            />

            <!-- Select Dropdown -->
            <select
                v-else-if="question.field_type === 'select'"
                :value="modelValue[question.id] || ''"
                @change="updateResponse(question.id, ($event.target as HTMLSelectElement).value)"
                class="w-full rounded-md border border-gray-300 px-3 py-2 focus:border-purple-500 focus:ring-2 focus:ring-purple-500 focus:outline-none"
                :class="{ 'border-red-500': hasError(question.id) }"
            >
                <option value="" disabled>Select an option</option>
                <option v-for="option in question.field_options" :key="option" :value="option">
                    {{ option }}
                </option>
            </select>

            <!-- Error Message -->
            <InputError :message="getError(question.id)" />
        </div>
    </div>
</template>
