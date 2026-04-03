<script setup lang="ts">
import EventController from '@/actions/App/Http/Controllers/EventController';
import OrganizationController from '@/actions/App/Http/Controllers/OrganizationController';
import EventCard from '@/components/features/organization/EventCard.vue';
import EmptyState from '@/components/shared/feedback/EmptyState.vue';
import Button from '@/components/ui/Button.vue';
import OrganiserHomeLayout from '@/layouts/OrganiserHomeLayout.vue';
import type { Event, EventsPageOrganization, Kpi } from '@/types';
import { Icon } from '@iconify/vue';
import { Deferred, Head, Link, router } from '@inertiajs/vue3';
import { computed, defineAsyncComponent, ref } from 'vue';

const CreateEventModal = defineAsyncComponent(() =>
    import('@/components/features/events/CreateEventModal.vue')
);
const SuccessModal = defineAsyncComponent(() =>
    import('@/components/features/events/create/SuccessModal.vue')
);

interface PaginatedEvents {
    data: Event[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
}

const props = defineProps<{
    events: PaginatedEvents;
    organizations: EventsPageOrganization[];
    kpis?: Kpi[];
    currentSort: string;
    organization?: {
        id: number;
        name: string;
        slug: string;
    };
}>();

// Computed URLs based on whether we're in org-scoped or all-events view
const backUrl = computed(() =>
    props.organization ? OrganizationController.manage.url(props.organization) : '/',
);

const pageTitle = computed(() =>
    props.organization ? `${props.organization.name} - Events` : 'All Events',
);

const headingTitle = computed(() =>
    props.organization ? `${props.organization.name} Events` : 'All Events',
);

// Modal state
const isCreateModalOpen = ref(false);
const showSuccess = ref(false);

// Computed
const hasEvents = computed(() => props.events.data.length > 0);
const hasOrganizations = computed(() => props.organizations.length > 0);

// Sort options
const sortOptions = [
    { label: 'Date Modified', value: 'updated_at' },
    { label: 'Date Created', value: 'created_at' },
    { label: 'Name A-Z', value: 'name_asc' },
    { label: 'Name Z-A', value: 'name_desc' },
];

const currentSortLabel = computed(() => {
    const option = sortOptions.find((opt) => opt.value === props.currentSort);
    return option?.label || 'Date Modified';
});

const filterItems = computed(() =>
    sortOptions.map((option) => ({
        label: option.label,
        icon: props.currentSort === option.value ? 'heroicons:check-20-solid' : undefined,
        onSelect: () => handleSortChange(option.value),
    }))
);

// Event handlers
const handleSortChange = (sort: string) => {
    const sortUrl = props.organization
        ? OrganizationController.events.url(props.organization, { query: { sort } })
        : EventController.index.url({ query: { sort } });

    router.get(
        sortUrl,
        {},
        {
            preserveState: true,
            preserveScroll: true,
        }
    );
};

const handleDeleteEvent = (event: Event) => {
    // TODO: Implement delete event modal
    console.log('Delete event:', event);
};
</script>

<template>
    <Head :title="pageTitle" />

    <OrganiserHomeLayout :organization="organization">
        <!-- Header -->
        <div
            class="-mx-4 mb-8 flex flex-col gap-4 px-4 py-[10px] sm:-mx-8 sm:flex-row sm:items-center sm:justify-between sm:px-8 md:-mx-12 md:px-12 lg:-mx-[80px] lg:px-[80px]"
        >
            <!-- Left: Back Arrow + Title -->
            <div class="flex items-center gap-[10px]">
                <Link :href="backUrl" prefetch class="transition-opacity hover:opacity-70">
                    <Icon icon="mdi:keyboard-return" class="h-[24px] w-[24px] text-black" />
                </Link>
                <h1 class="text-[24px] font-medium text-black sm:text-[28px] md:text-[32px]">{{ headingTitle }}</h1>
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

        <!-- Event Cards Grid -->
        <div v-if="hasEvents" class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-3">
            <EventCard
                v-for="event in events.data"
                :key="event.id"
                :event="event"
                :show-organization-name="!organization"
                @delete="handleDeleteEvent"
            />
        </div>

        <!-- Empty State -->
        <EmptyState
            v-else-if="hasOrganizations"
            icon="heroicons:calendar-days-20-solid"
            title="No Events Yet"
            description="Create your first event to get started with EventLink."
        >
            <template #action>
                <Button variant="primary" class="bg-eventlink" leading-icon="heroicons:plus-20-solid" @click="isCreateModalOpen = true">
                    Create Event
                </Button>
            </template>
        </EmptyState>

        <!-- No Organizations State -->
        <EmptyState
            v-else
            icon="heroicons:building-office-2-20-solid"
            title="No Organizations Yet"
            description="You need to create or join an organization before creating events."
        >
            <template #action>
                <Link :href="OrganizationController.index.url()">
                    <Button variant="primary" class="bg-eventlink" leading-icon="heroicons:arrow-left-20-solid">
                        Go to Organizations
                    </Button>
                </Link>
            </template>
        </EmptyState>

        <!-- Pagination -->
        <div v-if="hasEvents && events.last_page > 1" class="mt-8 flex justify-center">
            <nav class="flex items-center gap-2">
                <template v-for="link in events.links" :key="link.label">
                    <a
                        v-if="link.url"
                        :href="link.url"
                        :class="[
                            'flex h-8 min-w-8 items-center justify-center rounded-lg px-3 text-sm font-medium transition-colors',
                            link.active
                                ? 'bg-eventlink text-white'
                                : 'bg-gray-100 text-gray-700 hover:bg-gray-200',
                        ]"
                        @click.prevent="router.get(link.url, {}, { preserveScroll: true })"
                        v-html="link.label"
                    />
                    <span
                        v-else
                        class="flex h-8 min-w-8 items-center justify-center rounded-lg px-3 text-sm font-medium text-gray-400"
                        v-html="link.label"
                    />
                </template>
            </nav>
        </div>

        <!-- Floating Action Button for Creating Event -->
        <button
            v-if="hasEvents && hasOrganizations"
            class="fixed right-8 bottom-8 flex h-16 w-16 items-center justify-center rounded-full shadow-lg transition-all bg-eventlink hover:scale-105 hover:shadow-xl"
            @click="isCreateModalOpen = true"
        >
            <Icon icon="heroicons:plus-20-solid" class="h-8 w-8 text-white" />
        </button>

        <!-- Create Event Modal -->
        <Deferred data="kpis">
            <CreateEventModal
                v-model:open="isCreateModalOpen"
                :organizations="organizations"
                :kpis="kpis"
                :default-organization-id="organization?.id"
                @success="showSuccess = true"
            />
            <template #fallback>
                <CreateEventModal
                    v-model:open="isCreateModalOpen"
                    :organizations="organizations"
                    :kpis="[]"
                    :default-organization-id="organization?.id"
                    @success="showSuccess = true"
                />
            </template>
        </Deferred>

        <!-- Success Modal -->
        <SuccessModal
            :open="showSuccess"
            @update:open="showSuccess = $event"
            @close="showSuccess = false"
        />
    </OrganiserHomeLayout>
</template>
