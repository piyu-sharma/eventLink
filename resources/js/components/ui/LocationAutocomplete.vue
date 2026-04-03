<script setup lang="ts">
import { cn } from '@/lib/utils';
import { Icon } from '@iconify/vue';
import { useDebounceFn } from '@vueuse/core';
import { computed, ref, watch } from 'vue';

interface Location {
    id: string;
    name: string;
    city: string;
    country: string | null;
}

interface LocationAutocompleteProps {
    modelValue?: string;
    placeholder?: string;
    disabled?: boolean;
    size?: 'xs' | 'sm' | 'md' | 'lg' | 'xl';
    class?: string;
}

const props = withDefaults(defineProps<LocationAutocompleteProps>(), {
    placeholder: 'Search for a city...',
});

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

const inputValue = ref(props.modelValue ?? '');
const locations = ref<Location[]>([]);
const isLoading = ref(false);
const isOpen = ref(false);
const selectedIndex = ref(-1);

// Sync with external v-model changes
watch(
    () => props.modelValue,
    (newValue) => {
        inputValue.value = newValue ?? '';
    },
);

// Check if the input is empty
const isEmpty = computed(() => {
    return !inputValue.value || inputValue.value.trim() === '';
});

// Wrapper classes - matches Input.vue styling
const wrapperClasses = computed(() => {
    const base = 'relative flex items-center rounded-lg h-[29px] px-[5px] py-[5px] transition-shadow duration-200';

    if (isEmpty.value) {
        return cn(base, 'bg-[#D9D9D9] border-0 hover:shadow-[0_0_0_2px_rgba(75,41,118,0.3)] focus-within:shadow-[0_0_0_2px_rgba(75,41,118,0.3)]', props.class);
    }

    return cn(base, 'bg-white border border-[#D9D9D9] hover:shadow-[0_0_0_2px_rgba(75,41,118,0.3)] focus-within:shadow-[0_0_0_2px_rgba(75,41,118,0.3)]', props.class);
});

// Search locations with debounce
const searchLocations = useDebounceFn(async (query: string) => {
    if (query.length < 2) {
        locations.value = [];
        isOpen.value = false;
        return;
    }

    isLoading.value = true;

    try {
        const response = await fetch(`/onboarding/locations/search?q=${encodeURIComponent(query)}`);
        if (response.ok) {
            const data = await response.json();
            locations.value = data;
            isOpen.value = data.length > 0;
            selectedIndex.value = -1;
        }
    } catch {
        locations.value = [];
    } finally {
        isLoading.value = false;
    }
}, 300);

// Handle input changes
const handleInput = (event: Event) => {
    const target = event.target as HTMLInputElement;
    inputValue.value = target.value;
    emit('update:modelValue', target.value);
    searchLocations(target.value);
};

// Handle location selection
const selectLocation = (location: Location) => {
    inputValue.value = location.name;
    emit('update:modelValue', location.name);
    isOpen.value = false;
    locations.value = [];
};

// Keyboard navigation
const handleKeydown = (event: KeyboardEvent) => {
    if (!isOpen.value) return;

    switch (event.key) {
        case 'ArrowDown':
            event.preventDefault();
            selectedIndex.value = Math.min(selectedIndex.value + 1, locations.value.length - 1);
            break;
        case 'ArrowUp':
            event.preventDefault();
            selectedIndex.value = Math.max(selectedIndex.value - 1, 0);
            break;
        case 'Enter':
            event.preventDefault();
            if (selectedIndex.value >= 0 && locations.value[selectedIndex.value]) {
                selectLocation(locations.value[selectedIndex.value]);
            }
            break;
        case 'Escape':
            isOpen.value = false;
            break;
    }
};

// Close dropdown when clicking outside
const handleBlur = () => {
    // Delay to allow click events on dropdown items
    setTimeout(() => {
        isOpen.value = false;
    }, 200);
};
</script>

<template>
    <div class="relative">
        <div :class="wrapperClasses">
            <input
                :value="inputValue"
                :placeholder="placeholder"
                :disabled="disabled"
                type="text"
                class="flex-1 bg-transparent border-0 outline-none ring-0 focus:ring-0 focus:outline-none p-0 h-auto text-sm placeholder:text-gray-500"
                @input="handleInput"
                @keydown="handleKeydown"
                @blur="handleBlur"
                @focus="inputValue.length >= 2 && locations.length > 0 && (isOpen = true)"
            />
            <div v-if="isLoading" class="flex items-center ml-2">
                <Icon icon="mdi:loading" class="w-4 h-4 animate-spin text-gray-400" />
            </div>
        </div>

        <!-- Dropdown -->
        <div
            v-if="isOpen && locations.length > 0"
            class="absolute z-50 w-full mt-1 bg-white border border-gray-200 rounded-lg shadow-lg max-h-60 overflow-auto"
        >
            <button
                v-for="(location, index) in locations"
                :key="location.id"
                type="button"
                :class="[
                    'w-full px-3 py-2 text-left text-sm hover:bg-gray-50 focus:bg-gray-50 focus:outline-none',
                    selectedIndex === index ? 'bg-gray-50' : '',
                ]"
                @click="selectLocation(location)"
            >
                <div class="font-medium text-gray-900">{{ location.city }}</div>
                <div class="text-xs text-gray-500">{{ location.name }}</div>
            </button>
        </div>
    </div>
</template>
