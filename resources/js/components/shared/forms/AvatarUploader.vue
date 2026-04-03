<script setup lang="ts">
import Avatar from '@/components/ui/Avatar.vue';
import BaseModal from '@/components/ui/Modal/BaseModal.vue';
import Button from '@/components/ui/Button.vue';
import { cn } from '@/lib/utils';
import { Icon } from '@iconify/vue';
import { Cropper, type CropperResult } from 'vue-advanced-cropper';
import 'vue-advanced-cropper/dist/style.css';
import { computed, ref } from 'vue';

interface Props {
    modelValue: string | null;
    fallbackText?: string;
    size?: 'sm' | 'md' | 'lg';
    maxFileSize?: number;
    acceptedFormats?: string[];
    uploadEndpoint: string;
    deleteEndpoint?: string;
}

const props = withDefaults(defineProps<Props>(), {
    fallbackText: '',
    size: 'md',
    maxFileSize: 2 * 1024 * 1024, // 2MB
    acceptedFormats: () => ['image/jpeg', 'image/png', 'image/webp'],
});

const emit = defineEmits<{
    'update:modelValue': [url: string | null];
    'upload-start': [];
    'upload-success': [response: { avatar_url: string }];
    'upload-error': [error: string];
    'delete-success': [];
}>();

// Refs
const fileInput = ref<HTMLInputElement | null>(null);
const cropper = ref<InstanceType<typeof Cropper> | null>(null);
const showCropperModal = ref(false);
const selectedImageUrl = ref<string>('');
const uploading = ref(false);
const deleting = ref(false);
const error = ref<string>('');

// Computed
const hasCustomAvatar = computed(() => !!props.modelValue);

const displayedAvatar = computed(() => props.modelValue || undefined);

const sizeClasses = computed(() => {
    const sizes = {
        sm: 'size-[60px]',
        md: 'size-[80px]',
        lg: 'size-[100px]',
    };
    return sizes[props.size];
});

// Methods
const openFilePicker = () => {
    error.value = '';
    fileInput.value?.click();
};

const handleFileSelect = (event: Event) => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];

    if (!file) return;

    // Validate file type
    if (!props.acceptedFormats.includes(file.type)) {
        error.value = 'Please select a JPEG, PNG, or WebP image.';
        return;
    }

    // Validate file size
    if (file.size > props.maxFileSize) {
        error.value = `Image must be smaller than ${props.maxFileSize / (1024 * 1024)}MB.`;
        return;
    }

    // Create object URL for cropper
    selectedImageUrl.value = URL.createObjectURL(file);
    showCropperModal.value = true;

    // Reset input for re-selection
    target.value = '';
};

const cancelCrop = () => {
    showCropperModal.value = false;
    if (selectedImageUrl.value) {
        URL.revokeObjectURL(selectedImageUrl.value);
        selectedImageUrl.value = '';
    }
};

const cropAndUpload = async () => {
    if (!cropper.value) return;

    const result = cropper.value.getResult() as CropperResult;
    const canvas = result.canvas;

    if (!canvas) {
        error.value = 'Failed to crop image. Please try again.';
        return;
    }

    uploading.value = true;
    emit('upload-start');

    try {
        // Convert canvas to blob
        const blob = await new Promise<Blob>((resolve, reject) => {
            canvas.toBlob(
                (b) => (b ? resolve(b) : reject(new Error('Failed to create blob'))),
                'image/jpeg',
                0.9,
            );
        });

        // Create form data
        const formData = new FormData();
        formData.append('avatar', blob, 'avatar.jpg');

        // Get CSRF token
        const csrfToken =
            document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        // Upload
        const response = await fetch(props.uploadEndpoint, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                Accept: 'application/json',
            },
            body: formData,
        });

        const data = await response.json();

        if (!response.ok) {
            throw new Error(data.message || 'Upload failed');
        }

        emit('update:modelValue', data.avatar_url);
        emit('upload-success', data);
        showCropperModal.value = false;

        // Cleanup
        URL.revokeObjectURL(selectedImageUrl.value);
        selectedImageUrl.value = '';
    } catch (err) {
        const message = err instanceof Error ? err.message : 'Upload failed';
        error.value = message;
        emit('upload-error', message);
    } finally {
        uploading.value = false;
    }
};

const removeAvatar = async () => {
    if (!props.deleteEndpoint) return;

    deleting.value = true;

    try {
        const csrfToken =
            document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        const response = await fetch(props.deleteEndpoint, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                Accept: 'application/json',
            },
        });

        if (!response.ok) {
            throw new Error('Failed to remove avatar');
        }

        emit('update:modelValue', null);
        emit('delete-success');
    } catch (err) {
        const message = err instanceof Error ? err.message : 'Failed to remove avatar';
        error.value = message;
    } finally {
        deleting.value = false;
    }
};
</script>

<template>
    <div class="relative inline-block">
        <!-- Avatar Display -->
        <Avatar
            :src="displayedAvatar"
            :text="fallbackText"
            :class="cn(sizeClasses, 'border-2 border-white shadow-md')"
        />

        <!-- Upload Button -->
        <button
            type="button"
            class="absolute bottom-0 right-0 flex items-center justify-center w-8 h-8 bg-white rounded-full shadow-md cursor-pointer hover:bg-gray-50 hover:scale-110 transition-all duration-200"
            @click="openFilePicker"
        >
            <Icon
                :icon="hasCustomAvatar ? 'material-symbols:edit' : 'material-symbols:add-photo-alternate'"
                class="text-black"
                width="20"
                height="20"
            />
        </button>

        <!-- Remove Button -->
        <button
            v-if="hasCustomAvatar && deleteEndpoint"
            type="button"
            class="absolute -top-1 -right-1 flex items-center justify-center w-6 h-6 bg-red-500 text-white rounded-full shadow-md cursor-pointer hover:bg-red-600 hover:scale-110 transition-all duration-200"
            :disabled="deleting"
            @click="removeAvatar"
        >
            <Icon v-if="deleting" icon="mdi:loading" class="animate-spin" width="14" height="14" />
            <Icon v-else icon="material-symbols:close" width="14" height="14" />
        </button>

        <!-- Hidden File Input -->
        <input
            ref="fileInput"
            type="file"
            accept="image/jpeg,image/png,image/webp"
            class="hidden"
            @change="handleFileSelect"
        />

        <!-- Error Display -->
        <p v-if="error" class="absolute -bottom-6 left-1/2 -translate-x-1/2 whitespace-nowrap text-center text-xs text-red-500">
            {{ error }}
        </p>

        <!-- Cropper Modal -->
        <BaseModal
            v-model:open="showCropperModal"
            title="Crop Your Avatar"
            size="lg"
            body-class="p-10"
            @close="cancelCrop"
        >
            <h3 class="text-lg font-semibold text-center mb-4">Crop Your Avatar</h3>

            <div class="aspect-square w-full max-h-[400px] bg-gray-100 rounded-lg overflow-hidden">
                <Cropper
                    ref="cropper"
                    :src="selectedImageUrl"
                    :stencil-props="{
                        aspectRatio: 1,
                    }"
                    :resize-image="{
                        adjustStencil: false,
                    }"
                    image-restriction="stencil"
                    class="h-full"
                />
            </div>

            <p class="text-sm text-gray-500 text-center mt-2">
                Drag to reposition, scroll to zoom
            </p>

            <template #footer>
                <Button variant="ghost" class="text-[#323232]" @click="cancelCrop">
                    Cancel
                </Button>
                <Button
                    variant="primary"
                    class="bg-eventlink"
                    :loading="uploading"
                    :disabled="uploading"
                    @click="cropAndUpload"
                >
                    {{ uploading ? 'Uploading...' : 'Save Avatar' }}
                </Button>
            </template>
        </BaseModal>
    </div>
</template>
