<script setup lang="ts">
import { cn } from '@/lib/utils';
import { Icon } from '@iconify/vue';
import { computed } from 'vue';

interface Props {
    modelValue: boolean;
    error?: string;
}

const props = withDefaults(defineProps<Props>(), {
    modelValue: false,
});

const emit = defineEmits<{
    'update:modelValue': [value: boolean];
}>();

const isChecked = computed({
    get: () => props.modelValue,
    set: (value: boolean) => emit('update:modelValue', value),
});

const toggle = (): void => {
    isChecked.value = !isChecked.value;
};
</script>

<template>
    <div class="flex flex-col gap-1">
        <button
            type="button"
            class="group flex gap-[10px] items-start text-left w-full"
            @click="toggle"
        >
            <div
                :class="
                    cn(
                        'flex-shrink-0 w-[22px] h-[22px] rounded border-2 flex items-center justify-center transition-all duration-200 group-hover:scale-110',
                        isChecked ? 'bg-primary border-primary' : 'bg-transparent border-gray-400'
                    )
                "
            >
                <Icon
                    v-if="isChecked"
                    icon="mdi:check"
                    class="text-white w-4 h-4"
                />
            </div>
            <span class="text-xs font-light text-black leading-normal">
                <slot />
            </span>
        </button>
        <span v-if="error" class="text-xs text-red-500 ml-8">{{ error }}</span>
    </div>
</template>
