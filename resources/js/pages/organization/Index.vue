<script setup lang="ts">
import OrganizationController from '@/actions/App/Http/Controllers/OrganizationController';
import OrganizationCard from '@/components/features/organization/OrganizationCard.vue';
import EmptyState from '@/components/shared/feedback/EmptyState.vue';
import Button from '@/components/ui/Button.vue';
import { useOrganizationSort } from '@/composables/useOrganizationSort';
import OrganiserHomeLayout from '@/layouts/OrganiserHomeLayout.vue';
import type { UserOrganization } from '@/types';
import { Icon } from '@iconify/vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, defineAsyncComponent, ref, toRef } from 'vue';

const CreateOrganizationModal = defineAsyncComponent(() =>
    import('@/components/features/organization/CreateOrganizationModal.vue')
);
const DeleteOrganizationModal = defineAsyncComponent(() =>
    import('@/components/features/organization/DeleteOrganizationModal.vue')
);

const props = defineProps<{
    organizations: UserOrganization[];
}>();

// Sorting
const { currentSortLabel, sortedOrganizations, filterItems } = useOrganizationSort(toRef(props, 'organizations'));

// Modal state
const isCreateModalOpen = ref(false);
const isDeleteModalOpen = ref(false);
const organizationToDelete = ref<UserOrganization | null>(null);

// Computed
const hasOrganizations = computed(() => props.organizations.length > 0);

// Event handlers
const handleEnterWorkspace = (organization: UserOrganization) => {
    router.get(OrganizationController.manage.url(organization));
};

const openDeleteModal = (organization: UserOrganization) => {
    organizationToDelete.value = organization;
    isDeleteModalOpen.value = true;
};

const handleDeleteConfirm = () => {
    organizationToDelete.value = null;
};
</script>

<template>
    <Head title="All Organizations" />

    <OrganiserHomeLayout>
        <!-- Header -->
        <div
            class="-mx-4 mb-8 flex flex-col gap-4 px-4 py-[10px] sm:-mx-8 sm:flex-row sm:items-center sm:justify-between sm:px-8 md:-mx-12 md:px-12 lg:-mx-[80px] lg:px-[80px]"
        >
            <!-- Left: Back Arrow + Title -->
            <div class="flex items-center gap-[10px]">
                <Link href="/" prefetch class="transition-opacity hover:opacity-70">
                    <Icon icon="mdi:keyboard-return" class="h-[24px] w-[24px] text-black" />
                </Link>
                <h1 class="text-[24px] font-medium text-black sm:text-[28px] md:text-[32px]">All Organizations</h1>
            </div>

            <!-- Right: Filter Dropdown -->
            <UDropdownMenu
                :items="filterItems"
                :ui="{
                    content: 'min-w-[180px] bg-white shadow-lg rounded-lg border border-gray-200',
                }"
            >
                <button class="flex items-center gap-1 transition-opacity hover:opacity-70">
                    <span class="text-[14px] font-normal text-black sm:text-[16px] md:text-[18px]">Filtered by: {{ currentSortLabel }}</span>
                    <Icon icon="mdi:expand-more" class="h-[19px] w-[19px] text-black" />
                </button>
            </UDropdownMenu>
        </div>

        <!-- Organization Cards Grid -->
        <div v-if="hasOrganizations" class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-3">
            <OrganizationCard
                v-for="org in sortedOrganizations"
                :key="org.id"
                :organization="org"
                @enter="handleEnterWorkspace"
                @delete="openDeleteModal"
            />
        </div>

        <!-- Empty State -->
        <EmptyState
            v-else
            icon="heroicons:building-office-2-20-solid"
            title="No Organizations Yet"
            description="Create your first organization to get started with EventLink."
        >
            <template #action>
                <Button variant="primary" class="bg-eventlink" leading-icon="heroicons:plus-20-solid" @click="isCreateModalOpen = true"> Create Organization </Button>
            </template>
        </EmptyState>

        <!-- Create Organization Modal -->
        <CreateOrganizationModal v-model:open="isCreateModalOpen" />

        <!-- Delete Organization Modal -->
        <DeleteOrganizationModal v-model:open="isDeleteModalOpen" :organization="organizationToDelete" @confirm="handleDeleteConfirm" />

        <!-- Floating Action Button for Creating Organization -->
        <button
            v-if="hasOrganizations"
            class="fixed right-8 bottom-8 flex h-16 w-16 items-center justify-center rounded-full shadow-lg transition-all bg-eventlink hover:scale-105 hover:shadow-xl"
            @click="isCreateModalOpen = true"
        >
            <Icon icon="heroicons:plus-20-solid" class="h-8 w-8 text-white" />
        </button>
    </OrganiserHomeLayout>
</template>
