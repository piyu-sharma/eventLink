<script setup lang="ts">
import MapboxMap from '@/components/ui/MapboxMap.vue';
import Input from '@/components/ui/Input.vue';
import Select from '@/components/ui/Select.vue';
import Textarea from '@/components/ui/Textarea.vue';
import { cn } from '@/lib/utils';
import type { CreateEventForm } from '@/types';
import { Icon } from '@iconify/vue';
import { useDebounceFn } from '@vueuse/core';
import { computed, ref, watch } from 'vue';

interface MapboxFeature {
    id: string;
    properties: {
        name?: string;
        full_address?: string;
        place_formatted?: string;
    };
    geometry: {
        coordinates: [number, number]; // [lng, lat]
    };
}

interface Props {
    modelValue: CreateEventForm;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    'update:modelValue': [value: CreateEventForm];
}>();

const searchQuery = ref(props.modelValue.location.address || '');
const suggestions = ref<MapboxFeature[]>([]);
const isSearching = ref(false);
const isDropdownOpen = ref(false);
const selectedIndex = ref(-1);

const mapboxToken = import.meta.env.VITE_MAPBOX_ACCESS_TOKEN;

watch(
    () => props.modelValue.location.address,
    (newAddress) => {
        searchQuery.value = newAddress || '';
    },
);

const isEmpty = computed(() => {
    return !searchQuery.value || searchQuery.value.trim() === '';
});

const wrapperClasses = computed(() => {
    const base = 'relative flex items-center rounded-lg h-[29px] px-[5px] py-[5px] text-sm transition-shadow duration-200';

    if (isEmpty.value) {
        return cn(base, 'border-0 bg-[#D9D9D9] focus-within:shadow-[0_0_0_2px_rgba(75,41,118,0.3)] hover:shadow-[0_0_0_2px_rgba(75,41,118,0.3)]');
    }

    return cn(
        base,
        'border border-[#D9D9D9] bg-white focus-within:shadow-[0_0_0_2px_rgba(75,41,118,0.3)] hover:shadow-[0_0_0_2px_rgba(75,41,118,0.3)]',
    );
});

const update = (field: keyof CreateEventForm, value: any) => {
    emit('update:modelValue', { ...props.modelValue, [field]: value });
};

const updateLocation = (updates: Partial<CreateEventForm['location']>) => {
    emit('update:modelValue', {
        ...props.modelValue,
        location: { ...props.modelValue.location, ...updates },
    });
};

const reverseGeocode = async (lat: number, lng: number): Promise<void> => {
    if (!mapboxToken) return;

    try {
        const params = new URLSearchParams({
            longitude: String(lng),
            latitude: String(lat),
            access_token: mapboxToken,
            limit: '1',
        });
        const response = await fetch(`https://api.mapbox.com/search/geocode/v6/reverse?${params}`);
        const data = await response.json();
        const feature = data.features?.[0];

        if (feature) {
            const address = feature.properties.full_address || feature.properties.place_formatted || feature.properties.name || '';
            searchQuery.value = address;
            updateLocation({ address });
        }
    } catch {
        // silently fail — coordinates are still saved
    }
};

const onCoordinatesUpdate = (coords: { latitude: number; longitude: number }) => {
    updateLocation({
        latitude: coords.latitude,
        longitude: coords.longitude,
    });
    reverseGeocode(coords.latitude, coords.longitude);
};

const clearLocation = () => {
    searchQuery.value = '';
    suggestions.value = [];
    isDropdownOpen.value = false;
    emit('update:modelValue', {
        ...props.modelValue,
        location: { latitude: null, longitude: null, address: '' },
        venue_type: '',
        capacity: null,
        location_details: '',
    });
};

const venueTypeOptions = [
    { label: 'Formal & Professional', value: 'formal_professional' },
    { label: 'Creative & Casual', value: 'creative_casual' },
    { label: 'Performance & Entertainment', value: 'performance_entertainment' },
    { label: 'Outdoor & Unique', value: 'outdoor_unique' },
    { label: 'Commercial & Expos', value: 'commercial_expos' },
    { label: 'Social & Lifestyle', value: 'social_lifestyle' },
];

const searchPlaces = useDebounceFn(async (query: string) => {
    if (query.length < 2 || !mapboxToken) {
        suggestions.value = [];
        isDropdownOpen.value = false;
        return;
    }

    isSearching.value = true;

    try {
        const params = new URLSearchParams({
            q: query,
            access_token: mapboxToken,
            limit: '5',
            proximity: 'ip',
        });
        const response = await fetch(`https://api.mapbox.com/search/geocode/v6/forward?${params}`);
        const data = await response.json();

        suggestions.value = data.features ?? [];
        isDropdownOpen.value = suggestions.value.length > 0;
        selectedIndex.value = -1;
    } catch {
        suggestions.value = [];
        isDropdownOpen.value = false;
    } finally {
        isSearching.value = false;
    }
}, 300);

const selectPlace = (feature: MapboxFeature) => {
    isDropdownOpen.value = false;
    suggestions.value = [];

    const [lng, lat] = feature.geometry.coordinates;
    const address = feature.properties.full_address || feature.properties.place_formatted || feature.properties.name || '';

    searchQuery.value = address;
    updateLocation({ latitude: lat, longitude: lng, address });
};

const handleInput = (event: Event) => {
    const target = event.target as HTMLInputElement;
    searchQuery.value = target.value;
    searchPlaces(target.value);
};

const handleKeydown = (event: KeyboardEvent) => {
    if (!isDropdownOpen.value) return;

    switch (event.key) {
        case 'ArrowDown':
            event.preventDefault();
            selectedIndex.value = Math.min(selectedIndex.value + 1, suggestions.value.length - 1);
            break;
        case 'ArrowUp':
            event.preventDefault();
            selectedIndex.value = Math.max(selectedIndex.value - 1, 0);
            break;
        case 'Enter':
            event.preventDefault();
            if (selectedIndex.value >= 0 && suggestions.value[selectedIndex.value]) {
                selectPlace(suggestions.value[selectedIndex.value]);
            }
            break;
        case 'Escape':
            isDropdownOpen.value = false;
            break;
    }
};

const handleBlur = () => {
    setTimeout(() => {
        isDropdownOpen.value = false;
    }, 200);
};
</script>

<template>
    <div class="flex flex-col items-center gap-5">
        <div class="flex flex-col items-center justify-center gap-2 pt-[80px]">
            <p class="text-[22px] font-medium text-primary">4.</p>
            <div class="flex flex-col">
                <h2 class="text-[28px] font-normal text-black">Where will it be held?</h2>
            </div>
        </div>

        <div class="mt-[20px] mb-[40px] grid w-[500px] grid-cols-1 gap-6 lg:grid-cols-2">
            <!-- Left: Map -->
            <div class="flex flex-col gap-3">
                <!-- Location autocomplete search -->
                <div class="relative">
                    <div :class="wrapperClasses">
                        <input
                            :value="searchQuery"
                            type="text"
                            placeholder="Pick a location"
                            class="flex-1 border-0 bg-transparent p-0 text-sm ring-0 outline-none placeholder:text-gray-500 focus:ring-0 focus:outline-none"
                            @input="handleInput"
                            @keydown="handleKeydown"
                            @blur="handleBlur"
                            @focus="searchQuery.length >= 2 && suggestions.length > 0 && (isDropdownOpen = true)"
                        />
                        <div class="ml-2 flex items-center">
                            <Icon v-if="isSearching" icon="mdi:loading" class="h-4 w-4 animate-spin text-gray-400" />
                            <Icon v-else icon="mdi:magnify" class="h-4 w-4 text-gray-400" />
                        </div>
                    </div>

                    <!-- Predictions dropdown -->
                    <div
                        v-if="isDropdownOpen && suggestions.length > 0"
                        class="absolute z-50 mt-1 w-full overflow-auto rounded-lg border border-gray-200 bg-white shadow-lg"
                    >
                        <button
                            v-for="(feature, index) in suggestions"
                            :key="feature.id"
                            type="button"
                            :class="[
                                'w-full px-3 py-2 text-left text-sm hover:bg-gray-50 focus:bg-gray-50 focus:outline-none',
                                selectedIndex === index ? 'bg-gray-50' : '',
                            ]"
                            @mousedown.prevent="selectPlace(feature)"
                        >
                            <div class="font-medium text-gray-900">
                                {{ feature.properties.name || feature.properties.full_address }}
                            </div>
                            <div v-if="feature.properties.place_formatted" class="text-xs text-gray-500">
                                {{ feature.properties.place_formatted }}
                            </div>
                        </button>
                    </div>
                </div>

                <MapboxMap
                    :latitude="modelValue.location.latitude"
                    :longitude="modelValue.location.longitude"
                    height="220px"
                    @update:coordinates="onCoordinatesUpdate"
                />
            </div>

            <!-- Right: Details -->
            <div class="flex flex-col gap-3">
                <div class="flex flex-col gap-1.5">
                    <Textarea
                        :model-value="modelValue.location_details"
                        :rows="2"
                        placeholder="Other Details i.e Room Number"
                        @update:model-value="update('location_details', $event)"
                    />
                </div>

                <div class="flex flex-col gap-1.5">
                    <Input
                        :model-value="modelValue.capacity ?? undefined"
                        type="number"
                        placeholder="Capacity (Number)"
                        @update:model-value="update('capacity', $event ? Number($event) : null)"
                    />
                </div>

                <div class="flex flex-col">
                    <Select
                        :model-value="modelValue.venue_type"
                        placeholder="Venue Type"
                        :items="venueTypeOptions"
                        value-key="value"
                        label-key="label"
                        @update:model-value="update('venue_type', $event)"
                    />
                    <div class="flex justify-end">
                        <button class="mt-3 w-fit text-[16px] underline" @click="clearLocation">I don't know yet</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
