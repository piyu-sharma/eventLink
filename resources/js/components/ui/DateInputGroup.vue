<script setup lang="ts">
import { cn } from '@/lib/utils';
import { computed, ref, watch } from 'vue';

interface Props {
    modelValue: string | null;
    error?: string;
    isValid?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    modelValue: null,
    isValid: true,
});

const emit = defineEmits<{
    'update:modelValue': [value: string | null];
    'update:isValid': [value: boolean];
}>();

const day = ref<string>('');
const month = ref<string>('');
const year = ref<string>('');

// Parse initial modelValue if provided (format: YYYY-MM-DD)
watch(
    () => props.modelValue,
    (newValue) => {
        if (newValue) {
            const parts = newValue.split('-');
            if (parts.length === 3) {
                year.value = parts[0];
                month.value = parts[1];
                day.value = parts[2];
            }
        } else {
            day.value = '';
            month.value = '';
            year.value = '';
        }
    },
    { immediate: true }
);

// Emit combined date when any field changes
const updateDate = (): void => {
    if (day.value && month.value && year.value) {
        const paddedDay = day.value.padStart(2, '0');
        const paddedMonth = month.value.padStart(2, '0');
        emit('update:modelValue', `${year.value}-${paddedMonth}-${paddedDay}`);
    } else if (!day.value && !month.value && !year.value) {
        emit('update:modelValue', null);
    }
};

// Validation: check if date is complete and valid
const isDateValid = computed(() => {
    // If all empty, it's valid (optional field)
    if (!day.value && !month.value && !year.value) return true;

    // If partially filled, invalid
    if (!day.value || !month.value || year.value.length < 4) return false;

    // Validate ranges
    const d = parseInt(day.value);
    const m = parseInt(month.value);
    const y = parseInt(year.value);

    if (d < 1 || d > 31 || m < 1 || m > 12 || y < 1900) return false;

    // Check if it forms a real date (handles Feb 30, etc.)
    const date = new Date(y, m - 1, d);
    if (date.getFullYear() !== y || date.getMonth() !== m - 1 || date.getDate() !== d) {
        return false;
    }

    // Check if date is before today (for birthday)
    return date < new Date();
});

// Emit validity changes
watch(isDateValid, (val) => emit('update:isValid', val), { immediate: true });

// Validate and limit input
const handleDayInput = (event: Event): void => {
    const input = event.target as HTMLInputElement;
    let value = input.value.replace(/\D/g, '');
    if (parseInt(value) > 31) value = '31';
    if (value.length > 2) value = value.slice(0, 2);
    day.value = value;
    updateDate();
};

const handleMonthInput = (event: Event): void => {
    const input = event.target as HTMLInputElement;
    let value = input.value.replace(/\D/g, '');
    if (parseInt(value) > 12) value = '12';
    if (value.length > 2) value = value.slice(0, 2);
    month.value = value;
    updateDate();
};

const handleYearInput = (event: Event): void => {
    const input = event.target as HTMLInputElement;
    let value = input.value.replace(/\D/g, '');
    if (value.length > 4) value = value.slice(0, 4);
    year.value = value;
    updateDate();
};

// Prevent non-numeric key presses
const handleKeydown = (event: KeyboardEvent): void => {
    // Allow: backspace, delete, tab, escape, enter, arrows
    const allowedKeys = ['Backspace', 'Delete', 'Tab', 'Escape', 'Enter', 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'];
    if (allowedKeys.includes(event.key)) return;

    // Allow Ctrl/Cmd + A, C, V, X (select all, copy, paste, cut)
    if ((event.ctrlKey || event.metaKey) && ['a', 'c', 'v', 'x'].includes(event.key.toLowerCase())) return;

    // Block non-numeric keys
    if (!/^\d$/.test(event.key)) {
        event.preventDefault();
    }
};

const inputClass = computed(() =>
    cn(
        'w-[60px] h-[29px] px-[5px] py-[5px] rounded-lg text-sm font-normal text-center',
        'border border-[#D9D9D9] bg-transparent',
        'transition-shadow duration-200',
        'hover:shadow-[0_0_0_2px_rgba(75,41,118,0.3)]',
        'focus:outline-none focus:shadow-[0_0_0_2px_rgba(75,41,118,0.3)]',
        'placeholder:text-gray-500'
    )
);
</script>

<template>
    <div class="flex flex-col gap-1">
        <div class="flex gap-[5px] items-center">
            <input
                type="text"
                inputmode="numeric"
                pattern="[0-9]*"
                :value="day"
                :class="inputClass"
                placeholder="DD"
                maxlength="2"
                @keydown="handleKeydown"
                @input="handleDayInput"
            />
            <input
                type="text"
                inputmode="numeric"
                pattern="[0-9]*"
                :value="month"
                :class="inputClass"
                placeholder="MM"
                maxlength="2"
                @keydown="handleKeydown"
                @input="handleMonthInput"
            />
            <input
                type="text"
                inputmode="numeric"
                pattern="[0-9]*"
                :value="year"
                :class="[inputClass, 'w-[80px]']"
                placeholder="YYYY"
                maxlength="4"
                @keydown="handleKeydown"
                @input="handleYearInput"
            />
        </div>
        <span v-if="error" class="text-xs text-red-500">{{ error }}</span>
    </div>
</template>
