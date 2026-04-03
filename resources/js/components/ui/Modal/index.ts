/**
 * Modal Component System
 *
 * A standardized set of modal components built on top of Nuxt UI's UModal.
 * Provides consistent patterns for dialogs, confirmations, and form modals.
 *
 * @example
 * ```vue
 * <script setup lang="ts">
 * import { BaseModal } from '@/components/ui/Modal';
 * </script>
 *
 * <template>
 *   <BaseModal v-model:open="isOpen" title="My Modal">
 *     <p>Modal content here</p>
 *     <template #footer>
 *       <Button @click="isOpen = false">Close</Button>
 *     </template>
 *   </BaseModal>
 * </template>
 * ```
 */

// Base modal component - foundation for all modal types
export { default as BaseModal } from './BaseModal.vue';

// Confirmation modal - for delete/destructive confirmations
export { default as ConfirmModal } from './ConfirmModal.vue';

// Form modal - for form-based modals with Inertia integration
export { default as FormModal } from './FormModal.vue';
