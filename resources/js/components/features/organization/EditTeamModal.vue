<script setup lang="ts">
import TeamController from '@/actions/App/Http/Controllers/TeamController';
import Badge from '@/components/ui/Badge.vue';
import BaseModal from '@/components/ui/Modal/BaseModal.vue';
import Button from '@/components/ui/Button.vue';
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import Textarea from '@/components/ui/Textarea.vue';
import type { OrganizationAuthorization, Team } from '@/types';
import { Icon } from '@iconify/vue';
import { useForm } from '@inertiajs/vue3';
import { computed, onMounted, watch } from 'vue';

interface Props {
    open: boolean;
    organizationSlug: string;
    authorizations: OrganizationAuthorization[];
    team: Team | null;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    success: [];
}>();

interface ModuleSelection {
    selected: boolean;
    permission_level: 'view' | 'edit';
}

const form = useForm({
    name: '',
    description: '',
    moduleSelections: {} as Record<string, ModuleSelection>,
});

// Initialize form with team data
const initializeForm = () => {
    if (props.team) {
        form.name = props.team.name;
        form.description = props.team.description || '';

        const selections: Record<string, ModuleSelection> = {};
        props.authorizations.forEach((auth) => {
            selections[auth.id] = {
                selected: false,
                permission_level: 'view',
            };
        });

        props.team.authorizations?.forEach((teamAuth) => {
            if (selections[teamAuth.authorization_id]) {
                selections[teamAuth.authorization_id] = {
                    selected: true,
                    permission_level: teamAuth.permission_level,
                };
            }
        });

        form.moduleSelections = selections;
    }
    form.clearErrors();
};

// Watch open prop - reset form when modal opens
watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            initializeForm();
        }
    },
);

// Watch team prop - reset form when team changes
watch(
    () => props.team,
    () => {
        if (props.open) {
            initializeForm();
        }
    },
);

// Initialize on mount if modal starts open
onMounted(() => {
    if (props.open && props.team) {
        initializeForm();
    }
});

const closeModal = () => {
    form.clearErrors();
    emit('update:open', false);
};

const selectedModules = computed(() => {
    return Object.entries(form.moduleSelections)
        .filter(([_, value]) => value.selected)
        .map(([authId, value]) => ({
            authorization_id: authId,
            permission_level: value.permission_level,
        }));
});

const handleSubmit = () => {
    if (!props.team) return;

    const data = {
        name: form.name,
        description: form.description || null,
        modules: selectedModules.value,
    };

    form.transform(() => data).put(TeamController.update.url({ organization: props.organizationSlug, team: props.team.id }), {
        preserveScroll: true,
        onSuccess: () => {
            emit('update:open', false);
            emit('success');
        },
    });
};

const toggleModule = (authId: string) => {
    form.moduleSelections[authId].selected = !form.moduleSelections[authId].selected;
};

const setPermissionLevel = (authId: string, level: 'view' | 'edit') => {
    form.moduleSelections[authId].permission_level = level;
};
</script>

<template>
    <BaseModal
        :open="open"
        title="Edit Team Access"
        description="Update the team's name, description, and module access"
        size="5xl"
        :show-close="false"
        body-class="p-10"
        @update:open="emit('update:open', $event)"
    >
        <form class="flex flex-col gap-8" @submit.prevent="handleSubmit">
            <!-- Modal Header -->
            <div class="text-center">
                <p class="text-base font-light text-black">Update the team's name, description, and module access.</p>
                <h2 class="text-2xl font-semibold text-black">Edit Team Access</h2>
            </div>

            <!-- Two Column Layout -->
            <div class="grid grid-cols-1 gap-10 md:grid-cols-2">
                <!-- Left Column: Form Fields -->
                <div class="flex flex-col gap-6">
                    <!-- Team Name -->
                    <div class="flex flex-col space-y-2">
                        <Label for="name" class="text-lg font-semibold text-black">Team Name</Label>
                        <Input v-model="form.name" placeholder="i.e. Operations, Activity, Sales, Sponsor Support" size="md" variant="outline" />
                        <span v-if="form.errors.name" class="text-xs text-red-500">{{ form.errors.name }}</span>
                    </div>

                    <!-- Team Description -->
                    <div class="flex flex-col space-y-2">
                        <div class="flex items-center gap-2">
                            <Label for="description" class="text-lg font-semibold text-black">Team Description</Label>
                            <Badge variant="primary" size="sm" icon="mdi:sparkles">For AI Prompting</Badge>
                        </div>
                        <Textarea
                            v-model="form.description"
                            :rows="4"
                            placeholder="Describe what this team is responsible for. This helps assign the right access."
                        ></Textarea>
                        <span v-if="form.errors.description" class="text-xs text-red-500">{{ form.errors.description }}</span>
                    </div>

                    <!-- Access Conditions Info -->
                    <div class="flex flex-col gap-3">
                        <h3 class="text-lg font-semibold text-black">Access Conditions</h3>
                        <ul class="list-disc space-y-1 pl-5 text-sm font-light text-black">
                            <li>Members will be able to access assigned events only.</li>
                            <li>Access applies to all team members.</li>
                            <li>Members will have access to files in selected modules.</li>
                            <li>Organization role does not affect team access.</li>
                        </ul>
                    </div>
                </div>

                <!-- Right Column: Module Access Card -->
                <div class="flex flex-col gap-5 rounded-[10px] bg-white p-4 shadow-[0px_5px_20px_0px_rgba(0,0,0,0.1)]">
                    <h3 class="text-lg font-semibold">Module Access</h3>
                    <p class="text-sm font-light">Select which modules this team can access. Edit permissions apply to all team members.</p>

                    <!-- Module Checkboxes -->
                    <div class="flex flex-col gap-[10px]">
                        <div v-for="auth in authorizations" :key="auth.id" class="flex items-center gap-[10px]">
                            <!-- Icon-based Checkbox -->
                            <button
                                type="button"
                                class="flex h-[22px] w-[22px] shrink-0 items-center justify-center focus:outline-none"
                                @click="toggleModule(auth.id)"
                            >
                                <Icon
                                    v-if="form.moduleSelections[auth.id]?.selected"
                                    icon="mdi:checkbox-marked"
                                    class="h-[22px] w-[22px] text-[#323232]"
                                />
                                <Icon v-else icon="mdi:checkbox-blank-outline" class="h-[22px] w-[22px] text-[#323232]" />
                            </button>

                            <!-- Module Name -->
                            <span class="text-sm font-light text-black">{{ auth.name }}</span>

                            <!-- Permission Level Pill Dropdown -->
                            <UDropdownMenu
                                :items="[
                                    { label: 'view', onSelect: () => setPermissionLevel(auth.id, 'view') },
                                    { label: 'edit', onSelect: () => setPermissionLevel(auth.id, 'edit') },
                                ]"
                                :ui="{
                                    content: 'min-w-[60px]',
                                }"
                            >
                                <button
                                    type="button"
                                    class="ml-auto flex items-center gap-0.5 rounded-[10px] py-0.5 pr-0 pl-[5px] text-sm transition-colors"
                                    :class="
                                        form.moduleSelections[auth.id]?.selected
                                            ? 'border border-black bg-white text-black'
                                            : 'pointer-events-none bg-[#d9d9d9] text-[#777]'
                                    "
                                >
                                    <span>{{ form.moduleSelections[auth.id]?.permission_level || 'view' }}</span>
                                    <Icon icon="mdi:arrow-drop-down-circle" class="h-5 w-5" />
                                </button>
                            </UDropdownMenu>
                        </div>
                    </div>

                    <!-- No modules message if empty -->
                    <div v-if="authorizations.length === 0" class="py-8 text-center text-gray-500">
                        <Icon icon="mdi:package-variant" class="mx-auto mb-2 h-8 w-8" />
                        <p>No modules available</p>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="flex items-center justify-between pt-4">
                <Button type="button" variant="ghost" class="text-[#323232]" @click="closeModal">Cancel</Button>
                <Button type="submit" variant="primary" class="bg-eventlink" :disabled="form.processing || !form.name" :loading="form.processing">
                    {{ form.processing ? 'Saving...' : 'Save Changes' }}
                </Button>
            </div>
        </form>
    </BaseModal>
</template>
