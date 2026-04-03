import { computed, ref, type Ref } from 'vue';
import type { UserOrganization } from '@/types';

export type SortOption = 'name' | 'created_at' | 'recently_opened';

export interface SortConfig {
    label: string;
    value: SortOption;
}

export const sortOptions: SortConfig[] = [
    { label: 'Name', value: 'name' },
    { label: 'Creation Date', value: 'created_at' },
    { label: 'Recently Opened', value: 'recently_opened' },
];

export function useOrganizationSort(organizations: Ref<UserOrganization[]>) {
    const currentSort = ref<SortOption>('recently_opened');

    const currentSortLabel = computed(() => {
        return sortOptions.find((opt) => opt.value === currentSort.value)?.label || 'Name';
    });

    const sortedOrganizations = computed(() => {
        const orgs = [...organizations.value];

        switch (currentSort.value) {
            case 'name':
                return orgs.sort((a, b) => a.name.localeCompare(b.name));

            case 'created_at':
                return orgs.sort((a, b) => new Date(b.created_at).getTime() - new Date(a.created_at).getTime());

            case 'recently_opened':
                return orgs.sort((a, b) => {
                    if (!a.last_accessed_at && !b.last_accessed_at) {
                        return new Date(b.created_at).getTime() - new Date(a.created_at).getTime();
                    }
                    if (!a.last_accessed_at) return 1;
                    if (!b.last_accessed_at) return -1;
                    return new Date(b.last_accessed_at).getTime() - new Date(a.last_accessed_at).getTime();
                });

            default:
                return orgs;
        }
    });

    const filterItems = computed(() => {
        return sortOptions.map((option) => ({
            label: option.label,
            onSelect: () => (currentSort.value = option.value),
        }));
    });

    const setSort = (option: SortOption) => {
        currentSort.value = option;
    };

    return {
        currentSort,
        currentSortLabel,
        sortedOrganizations,
        filterItems,
        setSort,
    };
}
