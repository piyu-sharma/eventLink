<script setup lang="ts">
import { cn } from '@/lib/utils';
import { computed } from 'vue';

interface Option {
    value: string;
    label: string;
}

interface Props {
    options: Option[];
    modelValue: string | string[] | null;
    name?: string;
    error?: string;
    multiple?: boolean;
    containerClass?: string;
}

const props = withDefaults(defineProps<Props>(), {
    name: 'toggle-group',
    modelValue: null,
    multiple: false,
});

const emit = defineEmits<{
    'update:modelValue': [value: string | string[]];
}>();

const isSelected = (value: string): boolean => {
    if (props.multiple && Array.isArray(props.modelValue)) {
        return props.modelValue.includes(value);
    }
    return props.modelValue === value;
};

const selectOption = (value: string): void => {
    if (props.multiple) {
        const current = Array.isArray(props.modelValue) ? [...props.modelValue] : [];
        const index = current.indexOf(value);
        if (index >= 0) {
            current.splice(index, 1);
        } else {
            current.push(value);
        }
        emit('update:modelValue', current);
    } else {
        emit('update:modelValue', value);
    }
};
</script>

<template>
    <div class="flex flex-col gap-1">
        <div :class="cn('flex flex-wrap gap-[5px] items-center', containerClass)">
            <button
                v-for="option in options"
                :key="option.value"
                type="button"
                :class="
                    cn(
                        'px-[10px] py-[3px] rounded-[10px] text-sm font-normal transition-all duration-200',
                        isSelected(option.value)
                            ? 'bg-eventlink text-white border border-transparent'
                            : 'bg-transparent text-black border border-transparent ring-1 ring-primary hover:bg-primary/5'
                    )
                "
                @click="selectOption(option.value)"
            >
                {{ option.label }}
            </button>
        </div>
        <span v-if="error" class="text-xs text-red-500">{{ error }}</span>
    </div>
</template>
