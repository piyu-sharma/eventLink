<script setup lang="ts">
import { Icon } from '@iconify/vue';
import mapboxgl from 'mapbox-gl';
import 'mapbox-gl/dist/mapbox-gl.css';
import { onMounted, onUnmounted, ref, watch } from 'vue';

interface Props {
    latitude: number | null;
    longitude: number | null;
    zoom?: number;
    height?: string;
}

const props = withDefaults(defineProps<Props>(), {
    zoom: 13,
    height: '250px',
});

const emit = defineEmits<{
    'update:coordinates': [value: { latitude: number; longitude: number }];
}>();

const mapContainer = ref<HTMLElement | null>(null);
let map: mapboxgl.Map | null = null;
let marker: mapboxgl.Marker | null = null;
const isLoaded = ref(false);
const loadError = ref<string | null>(null);

const defaultCenter: [number, number] = [100.5018, 13.7563]; // Bangkok [lng, lat]

function getCenter(): [number, number] {
    if (props.latitude != null && props.longitude != null) {
        return [props.longitude, props.latitude];
    }
    return defaultCenter;
}

function updateMarker(lngLat: [number, number]): void {
    if (marker) {
        marker.setLngLat(lngLat);
    } else if (map) {
        marker = new mapboxgl.Marker({ draggable: true })
            .setLngLat(lngLat)
            .addTo(map);

        marker.on('dragend', () => {
            const pos = marker!.getLngLat();
            emit('update:coordinates', { latitude: pos.lat, longitude: pos.lng });
        });
    }
    map?.flyTo({ center: lngLat, duration: 500 });
}

function initMap(): void {
    if (!mapContainer.value) return;

    const token = import.meta.env.VITE_MAPBOX_ACCESS_TOKEN;
    if (!token) {
        loadError.value = 'Mapbox access token is not configured.';
        return;
    }

    mapboxgl.accessToken = token;

    const center = getCenter();

    map = new mapboxgl.Map({
        container: mapContainer.value,
        style: 'mapbox://styles/mapbox/streets-v12',
        center,
        zoom: props.zoom,
    });

    map.addControl(new mapboxgl.NavigationControl(), 'top-right');

    map.on('load', () => {
        isLoaded.value = true;

        if (props.latitude != null && props.longitude != null) {
            updateMarker([props.longitude, props.latitude]);
        }
    });

    map.on('click', (e: mapboxgl.MapMouseEvent) => {
        const { lng, lat } = e.lngLat;
        updateMarker([lng, lat]);
        emit('update:coordinates', { latitude: lat, longitude: lng });
    });
}

watch(
    () => [props.latitude, props.longitude],
    ([lat, lng]) => {
        if (lat != null && lng != null && map) {
            updateMarker([lng as number, lat as number]);
        }
    },
);

onMounted(() => {
    initMap();
});

onUnmounted(() => {
    map?.remove();
    map = null;
    marker = null;
});
</script>

<template>
    <div
        ref="mapContainer"
        class="w-full rounded-lg overflow-hidden bg-gray-100"
        :style="{ height }"
    >
        <!-- Loading state -->
        <div v-if="!isLoaded && !loadError" class="flex h-full items-center justify-center text-sm text-gray-400">
            Loading map...
        </div>

        <!-- Error state -->
        <div v-if="loadError" class="flex h-full flex-col items-center justify-center gap-2 px-4 text-center">
            <Icon icon="heroicons:exclamation-triangle-20-solid" class="h-8 w-8 text-gray-300" />
            <p class="text-sm text-gray-400">{{ loadError }}</p>
        </div>
    </div>
</template>
