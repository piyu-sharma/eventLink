<script setup lang="ts">
import BaseModal from '@/components/ui/Modal/BaseModal.vue';
import { Icon } from '@iconify/vue';
import { ref, computed } from 'vue';

interface Asset {
    id: string;
    url: string;
    name: string;
}

interface Props {
    title?: string;
    currentBanner?: string;
}

const props = withDefaults(defineProps<Props>(), {
    title: 'Select a banner for the event',
});

const emit = defineEmits<{
    'update:banner': [url: string];
    close: [];
}>();

const isOpen = ref(false);
const fileInputRef = ref<HTMLInputElement | null>(null);
const selectedAsset = ref<string | null>(null);
const uploadedAssets = ref<Asset[]>([]);

// Sample existing assets - this would come from API
const existingAssets = ref<Asset[]>([
    { id: '1', url: '/storage/banners/sample1.jpg', name: 'Beach Event' },
    { id: '2', url: '/storage/banners/sample2.jpg', name: 'City Night' },
    { id: '3', url: '/storage/banners/sample3.jpg', name: 'Carnival' },
    { id: '4', url: '/storage/banners/sample4.jpg', name: 'Movie Theme' },
]);

// Combine existing and uploaded assets
const allAssets = computed(() => {
    return [...uploadedAssets.value, ...existingAssets.value];
});

const openModal = () => {
    isOpen.value = true;
    selectedAsset.value = props.currentBanner || null;
    loadFromLocalStorage();
};

const closeModal = () => {
    isOpen.value = false;
    emit('close');
};

const handleUploadClick = () => {
    fileInputRef.value?.click();
};

const handleFileUpload = async (event: Event) => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];

    if (!file) return;

    // Validate file type
    if (!file.type.startsWith('image/')) {
        alert('Please select an image file');
        return;
    }

    // Validate file size (max 5MB)
    if (file.size > 5 * 1024 * 1024) {
        alert('Image size should be less than 5MB');
        return;
    }

    try {
        // Read file as base64 for persistence
        const reader = new FileReader();
        reader.onload = (e) => {
            const base64Url = e.target?.result as string;

            // Create new asset
            const newAsset: Asset = {
                id: `uploaded-${Date.now()}`,
                url: base64Url,
                name: file.name,
            };

            // Add to uploaded assets
            uploadedAssets.value.unshift(newAsset);

            // Save to localStorage for persistence
            saveToLocalStorage();

            // Auto-select the newly uploaded image
            selectedAsset.value = base64Url;

            // Emit the update immediately
            emit('update:banner', base64Url);
            closeModal();
        };

        reader.readAsDataURL(file);

        // Reset input
        if (target) target.value = '';
    } catch (error) {
        console.error('Error uploading file:', error);
        alert('Failed to upload image');
    }
};

const saveToLocalStorage = () => {
    try {
        localStorage.setItem('uploaded-banners', JSON.stringify(uploadedAssets.value));
    } catch (error) {
        console.error('Failed to save to localStorage:', error);
    }
};

const loadFromLocalStorage = () => {
    try {
        const stored = localStorage.getItem('uploaded-banners');
        if (stored) {
            uploadedAssets.value = JSON.parse(stored);
        }
    } catch (error) {
        console.error('Failed to load from localStorage:', error);
    }
};

const selectAsset = (asset: Asset) => {
    selectedAsset.value = asset.url;
};

const handleSelectAsset = () => {
    if (selectedAsset.value) {
        emit('update:banner', selectedAsset.value);
        closeModal();
    }
};

defineExpose({ openModal });
</script>

<template>
    <BaseModal
        v-model:open="isOpen"
        size="3xl"
        :show-close="true"
        @close="closeModal"
    >
        <div class="p-6">
            <!-- Header -->
            <div class="mb-6">
                <p class="text-sm text-gray-600">{{ title }}</p>
                <h2 class="text-2xl font-semibold text-black">Your Assets</h2>
            </div>

            <!-- Hidden file input -->
            <input
                ref="fileInputRef"
                type="file"
                accept="image/*"
                class="hidden"
                @change="handleFileUpload"
            />

            <!-- Assets Grid -->
            <div class="mb-6 grid grid-cols-4 gap-4">
                <!-- Upload Button First -->
                <button
                    type="button"
                    class="group flex aspect-video flex-col items-center justify-center rounded-lg border-2 border-dashed border-gray-300 bg-gray-50 transition-all hover:border-primary hover:bg-primary/5"
                    @click="handleUploadClick"
                >
                    <Icon icon="mdi:cloud-upload" class="mb-2 h-8 w-8 text-gray-400 group-hover:text-primary" />
                    <span class="text-sm font-medium text-gray-700 group-hover:text-primary">Upload from computer</span>
                    <span class="mt-1 text-xs text-gray-500">900 x 450 px</span>
                </button>

                <!-- All Assets (Uploaded + Existing) -->
                <button
                    v-for="asset in allAssets"
                    :key="asset.id"
                    type="button"
                    class="group relative aspect-video overflow-hidden rounded-lg border-2 transition-all"
                    :class="selectedAsset === asset.url ? 'border-primary ring-2 ring-primary/20' : 'border-gray-200 hover:border-gray-300'"
                    @click="selectAsset(asset)"
                >
                    <img
                        :src="asset.url"
                        :alt="asset.name"
                        class="h-full w-full object-cover"
                        @error="(e) => ((e.target as HTMLImageElement).src = 'https://via.placeholder.com/400x225?text=Image')"
                    />
                    <div
                        v-if="selectedAsset === asset.url"
                        class="absolute inset-0 flex items-center justify-center bg-primary/20"
                    >
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-primary">
                            <Icon icon="mdi:check" class="h-5 w-5 text-white" />
                        </div>
                    </div>
                </button>
            </div>
        </div>

        <!-- Footer -->
        <template #footer>
            <button
                type="button"
                class="rounded-lg px-6 py-2 text-sm font-medium text-gray-600 transition-colors hover:bg-gray-100"
                @click="closeModal"
            >
                Cancel
            </button>
            <button
                v-if="selectedAsset"
                type="button"
                class="rounded-lg bg-primary px-6 py-2 text-sm font-medium text-white transition-colors hover:bg-primary/90"
                @click="handleSelectAsset"
            >
                Select Banner
            </button>
        </template>
    </BaseModal>
</template>
