<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Input from '@/components/ui/Input.vue';
import Select from '@/components/ui/Select.vue';
import { Icon } from '@iconify/vue';
import OrganiserLayout from '@/layouts/OrganiserLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref, onMounted, onUnmounted } from 'vue';
import { cn } from '@/lib/utils';
import { manage } from '@/routes/org';
import collaborations from '@/routes/org/settings/collaborations';

interface Member {
    id: string;
    name: string;
    email: string;
    avatar: string;
    role: string;
}

interface Team {
    id: string;
    name: string;
    description: string;
    is_core_team: boolean;
    members_count: number;
    members: Member[];
}

interface CollaboratingOrganization {
    id: string;
    name: string;
    slug: string;
    logo_url?: string;
    organizationType?: string;
    owner?: {
        name: string;
        avatar?: string;
    };
}

interface Organization {
    id: string;
    name: string;
    slug: string;
    description?: string;
    logo_url?: string;
    collaboratingOrganizations: CollaboratingOrganization[];
    teams: Team[];
    approvers: Member[];
}

const props = defineProps<{
    organization: Organization;
    savedExecutors?: any[];
    savedApproverId?: string;
}>();

const showInviteModal = ref(false);
const showOrganizationDetails = ref(false);
const showAddMembersModal = ref(false);
const showChangeApproverModal = ref(false);
const showApproverMenu = ref(false);
const selectedExecutors = ref<Record<string, any[]>>({});
const selectedApprover = ref<any>(null);
const currentApprover = ref<any>(null);

const inviteForm = useForm({
    organization_id: '',
    organization_name: '',
});

const executorsForm = useForm({
    executors: [] as any[],
});

const approverForm = useForm({
    approver_id: '',
});

const selectedTeam = ref<string | null>(null);
const selectedMembers = ref<Set<string>>(new Set());
const teamSelections = ref<Record<string, Set<string>>>({});

const handleInviteOrganization = () => {
    showInviteModal.value = true;
};

const handleAddMembers = () => {
    // Populate teamSelections from selectedExecutors to show previously selected members
    teamSelections.value = {};
    Object.keys(selectedExecutors.value).forEach(teamId => {
        const memberIds = selectedExecutors.value[teamId].map(m => m.id);
        teamSelections.value[teamId] = new Set(memberIds);
    });

    showAddMembersModal.value = true;
    // Select first team by default
    if (props.organization.teams.length > 0) {
        selectedTeam.value = props.organization.teams[0].id;
        // Load selections for first team
        if (teamSelections.value[props.organization.teams[0].id]) {
            selectedMembers.value = new Set(teamSelections.value[props.organization.teams[0].id]);
        } else {
            selectedMembers.value = new Set();
        }
    }
};

const selectTeam = (teamId: string) => {
    // Save current selections before switching
    if (selectedTeam.value) {
        teamSelections.value[selectedTeam.value] = new Set(selectedMembers.value);
    }

    // Switch to new team
    selectedTeam.value = teamId;

    // Restore selections for the new team
    if (teamSelections.value[teamId]) {
        selectedMembers.value = new Set(teamSelections.value[teamId]);
    } else {
        selectedMembers.value.clear();
    }
};

const toggleMember = (memberId: string) => {
    if (selectedMembers.value.has(memberId)) {
        // Deselecting a member - only remove from current team
        selectedMembers.value.delete(memberId);
    } else {
        // Selecting a member - only add to current team
        selectedMembers.value.add(memberId);
    }
};

const toggleAllMembers = () => {
    if (!currentTeam.value) return;

    const allMemberIds = currentTeam.value.members.map(m => m.id);
    const allSelected = allMemberIds.every(id => selectedMembers.value.has(id));

    if (allSelected) {
        // Deselect all from current team only
        allMemberIds.forEach(id => {
            selectedMembers.value.delete(id);
        });
    } else {
        // Select all in current team only
        allMemberIds.forEach(id => {
            selectedMembers.value.add(id);
        });
    }
};

const isAllMembersSelected = computed(() => {
    if (!currentTeam.value || currentTeam.value.members.length === 0) return false;
    return currentTeam.value.members.every(m => selectedMembers.value.has(m.id));
});

const getTeamSelectionCount = (teamId: string) => {
    if (selectedTeam.value === teamId) {
        return selectedMembers.value.size;
    }
    return teamSelections.value[teamId]?.size || 0;
};

const isTeamSelected = (teamId: string) => {
    // Team is selected if it's currently being viewed OR has any members selected
    if (selectedTeam.value === teamId) {
        return true; // Currently viewing this team
    }

    // Check if this team has any saved selections
    const selections = teamSelections.value[teamId];
    return selections && selections.size > 0;
};

const isTeamFullySelected = (teamId: string) => {
    const team = props.organization.teams.find(t => t.id === teamId);
    if (!team || team.members.length === 0) return false;

    // Get selections for this specific team
    let selections: Set<string>;
    if (selectedTeam.value === teamId) {
        selections = selectedMembers.value;
    } else {
        selections = teamSelections.value[teamId] || new Set();
    }

    if (selections.size === 0) return false;
    if (selections.size !== team.members.length) return false;

    return team.members.every(m => selections.has(m.id));
};

const submitMembers = () => {
    // Save current team selections
    if (selectedTeam.value) {
        teamSelections.value[selectedTeam.value] = new Set(selectedMembers.value);
    }

    // Group selected members by team
    const executorsByTeam: Record<string, any[]> = {};
    const executorsData: any[] = [];

    props.organization.teams.forEach(team => {
        const teamMemberIds = teamSelections.value[team.id];
        if (teamMemberIds && teamMemberIds.size > 0) {
            executorsByTeam[team.id] = team.members.filter(m => teamMemberIds.has(m.id));

            // Prepare data for backend
            executorsData.push({
                team_id: team.id,
                member_ids: Array.from(teamMemberIds),
            });
        }
    });

    // Update local state immediately
    selectedExecutors.value = executorsByTeam;

    // Close modal
    showAddMembersModal.value = false;

    // Submit to backend
    executorsForm.executors = executorsData;
    executorsForm.post(`/org/${props.organization.slug}/team-management/executors`, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            console.log('Executors saved successfully');
        },
        onError: (errors) => {
            console.error('Error saving executors:', errors);
        },
    });
};

const submitInvite = () => {
    inviteForm.post(collaborations.invite.url({ organization: props.organization.slug }), {
        onSuccess: () => {
            showInviteModal.value = false;
            inviteForm.reset();
        },
    });
};

const currentTeam = computed(() => {
    return props.organization.teams.find(t => t.id === selectedTeam.value);
});

const navigateToManage = () => {
    router.visit(manage.url({ organization: props.organization.slug }));
};

const getInitials = (name: string): string => {
    return name
        .split(' ')
        .map((n) => n[0])
        .join('')
        .toUpperCase()
        .slice(0, 2);
};

const handleChangeApprover = () => {
    showApproverMenu.value = false;
    showChangeApproverModal.value = true;
};

const handleViewApproverDashboard = () => {
    showApproverMenu.value = false;
    router.visit(`/org/${props.organization.slug}/approver`);
};

const selectApprover = (user: any) => {
    selectedApprover.value = user;
};

const submitApproverChange = () => {
    if (selectedApprover.value) {
        // Update local state immediately
        currentApprover.value = selectedApprover.value;
        showChangeApproverModal.value = false;

        // Submit to backend
        approverForm.approver_id = selectedApprover.value.id;
        approverForm.post(`/org/${props.organization.slug}/team-management/approver`, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                console.log('Approver changed successfully');
                selectedApprover.value = null;
            },
            onError: (errors) => {
                console.error('Error changing approver:', errors);
                // Revert local state on error
                initializeApprover();
            },
        });
    }
};

const cancelApproverChange = () => {
    showChangeApproverModal.value = false;
    selectedApprover.value = null;
};

// Initialize current approver from organization approvers
const initializeApprover = () => {
    console.log('initializeApprover called');
    // Check if there's a saved approver
    if (props.savedApproverId) {
        console.log('Saved approver ID:', props.savedApproverId);
        const savedApprover = props.organization.approvers.find(a => a.id === props.savedApproverId);
        if (savedApprover) {
            currentApprover.value = savedApprover;
            console.log('Set current approver to saved:', savedApprover.name);
            return;
        }
    }

    // Otherwise use first approver
    if (props.organization.approvers && props.organization.approvers.length > 0) {
        currentApprover.value = props.organization.approvers[0];
        console.log('Set current approver to first:', props.organization.approvers[0].name);
    }
};

// Initialize saved executors
const initializeExecutors = () => {
    console.log('initializeExecutors called');
    if (props.savedExecutors && props.savedExecutors.length > 0) {
        console.log('Found saved executors:', props.savedExecutors);
        const executorsByTeam: Record<string, any[]> = {};

        props.savedExecutors.forEach((executor: any) => {
            const team = props.organization.teams.find(t => t.id === executor.team_id);
            if (team) {
                executorsByTeam[team.id] = team.members.filter(m => executor.member_ids.includes(m.id));
                console.log(`Team ${team.name} has ${executorsByTeam[team.id].length} executors`);
            }
        });

        selectedExecutors.value = executorsByTeam;
        console.log('selectedExecutors set to:', selectedExecutors.value);
    } else {
        console.log('No saved executors found');
    }
};

// Computed properties for grouping users
const primaryOwners = computed(() => {
    return props.organization.approvers.filter(u => u.role === 'owner');
});

const coOwners = computed(() => {
    return props.organization.approvers.filter(u => u.role === 'co_owner');
});

const admins = computed(() => {
    return props.organization.approvers.filter(u => u.role === 'admin');
});

// Close dropdown when clicking outside
const handleClickOutside = (event: MouseEvent) => {
    if (showApproverMenu.value) {
        showApproverMenu.value = false;
    }
};

onMounted(() => {
    console.log('Initializing data...');
    console.log('savedExecutors:', props.savedExecutors);
    console.log('savedApproverId:', props.savedApproverId);

    // Initialize on mount
    initializeApprover();
    initializeExecutors();

    document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside);
});
</script>

<template>
    <Head title="Team Management" />

    <OrganiserLayout>
        <div class="mx-auto flex w-full max-w-[1400px] flex-col gap-6">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 sm:text-[28px]">Team Management</h1>
                    <p class="text-[13px] text-gray-500 sm:text-[14px]">Invite, Set, Control, Collaborate</p>
                </div>
                <Button
                    @click="handleViewApproverDashboard"
                    leading-icon="mdi:view-dashboard"
                    variant="primary"
                    class="shrink-0 bg-gradient-to-r from-primary to-secondary"
                >
                    Approver Dashboard
                </Button>
            </div>

            <!-- Collaborating Organizations Section -->
            <Card class="overflow-hidden p-6 lg:p-8" :class="cn('bg-gradient-to-br from-[#4b2976] via-[#6b3b8f] to-[#b53a70]')">
                <div class="mb-6 flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-center">
                    <h2 class="text-[16px] font-semibold text-white sm:text-[17px]">Collaborating Organizations</h2>
                    <Button
                        variant="outline"
                        size="sm"
                        leading-icon="mdi:plus"
                        class="bg-purple-900 text-[14px] text-white hover:bg-white/20"
                        @click="handleInviteOrganization"
                    >
                        Invite External Organizations
                    </Button>
                </div>

                <div class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
                    <!-- Existing Collaborating Organizations -->
                    <div
                        v-for="org in organization.collaboratingOrganizations"
                        :key="org.id"
                        class="group relative flex aspect-square flex-col overflow-hidden rounded-2xl border border-white/20 bg-white/10 backdrop-blur-sm transition-all hover:bg-white/15"
                    >
                        <div class="flex flex-1 flex-col items-start justify-between p-5">
                            <div class="text-left">
                                <h3 class="text-2xl font-bold leading-tight text-white sm:text-[28px]">{{ getInitials(org.name) }}</h3>
                            </div>
                            <div>
                                <p class="text-[11px] leading-tight text-white/90">
                                    {{ org.organizationType || org.name }}
                                </p>
                                <p class="mt-0.5 text-[10px] text-white/60">Collaborating Org</p>
                            </div>
                        </div>
                    </div>

                    <!-- Add New Organization Card -->
                    <button
                        @click="handleInviteOrganization"
                        class="group flex aspect-square flex-col items-center justify-center rounded-2xl border-1 border-white/10 bg-white/10 transition-all hover:border-white/50 hover:bg-white/10"
                    >
                        <div class="flex flex-col items-center gap-2">
                            <div
                                class="flex h-14 w-14 items-center justify-center rounded-lg transition-all group-hover:bg-white/20"
                            >
                                <Icon icon="mdi:plus" class="text-[32px] text-white" />
                            </div>
                        </div>
                    </button>
                </div>
            </Card>

            <!-- Current Organization Info -->
            <Card class="!bg-transparent !p-0 !m-0 !shadow-none !border-none !rounded-none">
                <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-[16px] font-bold text-gray-900 lg:text-[18px]">
                            {{ organization.name }}
                            <span class="text-[14px] font-normal text-gray-500">(Your Organization)</span>
                        </h2>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <Button variant="outline" size="sm" leading-icon="mdi:pencil" class="text-[12px]">
                            Edit Selected Team
                        </Button>
                        <Button
                            variant="primary"
                            size="sm"
                            class="bg-[#77cbdb] text-[12px] text-gray-900 hover:bg-[#66bac9]"
                            @click="navigateToManage"
                        >
                            Go to Organization Manager
                        </Button>
                    </div>
                </div>

                <!-- Approvers Section -->
                <div class="mt-6">
                    <div class="inline-block">
                        <div
                            v-if="currentApprover"
                            class="min-w-[280px] rounded-2xl border border-gray-200 bg-white shadow-md"
                        >
                            <!-- Card Header -->
                            <div class="relative flex items-center justify-between border-b border-gray-100 px-5 py-3">
                                <h3 class="text-[13px] font-semibold text-gray-900">Approver</h3>
                                <button
                                    @click.stop="showApproverMenu = !showApproverMenu"
                                    class="text-gray-400 transition-colors hover:text-gray-600"
                                >
                                    <Icon icon="mdi:dots-vertical" class="text-[18px]" />
                                </button>

                                <!-- Dropdown Menu -->
                                <div
                                    v-if="showApproverMenu"
                                    class="absolute right-4 top-12 z-10 w-60 rounded-lg border border-gray-200 bg-white shadow-lg"
                                    @click.stop
                                >
                                    <button
                                        @click="handleViewApproverDashboard"
                                        class="flex w-full items-center gap-3 px-4 py-3 text-left text-[11px] text-gray-700 transition-colors hover:bg-gray-50"
                                    >
                                        <Icon icon="mdi:view-dashboard" class="text-[16px] text-blue-600" />
                                        <span class="whitespace-nowrap">View Approver Dashboard</span>
                                    </button>
                                    <button
                                        @click="handleChangeApprover"
                                        class="flex w-full items-center gap-3 border-t border-gray-100 px-4 py-3 text-left text-[11px] text-gray-700 transition-colors hover:bg-gray-50"
                                    >
                                        <Icon icon="mdi:account-switch" class="text-[16px] text-purple-600" />
                                        <span class="whitespace-nowrap">Change Approver for this event</span>
                                    </button>
                                </div>
                            </div>
                            <!-- Card Content -->
                            <div class="flex items-center gap-3 p-4">
                                <div v-if="currentApprover.avatar" class="h-12 w-12 overflow-hidden rounded-full">
                                    <img :src="currentApprover.avatar" :alt="currentApprover.name" class="h-full w-full object-cover" />
                                </div>
                                <div
                                    v-else
                                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-black text-[13px] font-semibold lowercase text-white"
                                >
                                    {{ getInitials(currentApprover.name).toLowerCase() }}
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-[13px] font-medium text-gray-900">{{ currentApprover.name }}</p>
                                    <p class="truncate text-[11px] text-gray-500">
                                        {{ currentApprover.role ? currentApprover.role.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase()) : 'Project Manager' }}
                                    </p>
                                </div>
                                <button
                                    @click="handleViewApproverDashboard"
                                    class="shrink-0 rounded-lg bg-eventlink p-2.5 text-white transition-colors hover:bg-purple-700"
                                    title="View Approver Dashboard"
                                >
                                    <Icon icon="mdi:view-dashboard" class="text-[18px]" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Selected Executors Section -->
                <div v-if="Object.keys(selectedExecutors).length > 0" class="mt-8">
                    <div class="inline-block space-y-4">
                        <div
                            v-for="(members, teamId) in selectedExecutors"
                            :key="teamId"
                            class="min-w-[280px] rounded-2xl border border-gray-200 bg-white shadow-md"
                        >
                            <!-- Team Header -->
                            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-3">
                                <div class="flex items-center gap-2">
                                    <h3 class="text-[13px] font-semibold text-gray-900">
                                        {{ organization.teams.find(t => t.id === teamId)?.name }}
                                    </h3>
                                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-purple-100 text-[11px] font-semibold text-purple-700">
                                        {{ members.length }}
                                    </span>
                                </div>
                                <button class="text-gray-400 transition-colors hover:text-gray-600">
                                    <Icon icon="mdi:dots-vertical" class="text-[18px]" />
                                </button>
                            </div>
                            <!-- Members List -->
                            <div class="divide-y divide-gray-100">
                                <div
                                    v-for="member in members"
                                    :key="member.id"
                                    class="flex items-center gap-3 px-5 py-3 transition-colors hover:bg-gray-50"
                                >
                                    <div v-if="member.avatar" class="h-10 w-10 overflow-hidden rounded-full">
                                        <img :src="member.avatar" :alt="member.name" class="h-full w-full object-cover" />
                                    </div>
                                    <div
                                        v-else
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-black text-[12px] font-semibold lowercase text-white"
                                    >
                                        {{ getInitials(member.name).toLowerCase() }}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-[13px] font-medium text-gray-900">{{ member.name }}</p>
                                        <p class="truncate text-[11px] text-gray-500">
                                            {{ member.role ? member.role : 'Team Member' }}
                                        </p>
                                    </div>
                                    <button class="shrink-0 rounded-lg bg-eventlink p-2 text-white transition-colors hover:bg-purple-700">
                                        <Icon icon="mdi:account" class="text-[16px]" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </Card>

            <!-- Floating Action Button -->
            <button
                class="fixed bottom-10 right-4 z-40 flex h-14 w-14 items-center justify-center rounded-full bg-eventlink text-white shadow-2xl transition-all hover:scale-105 hover:shadow-[0_20px_40px_rgba(181,58,112,0.4)] sm:bottom-18 sm:right-14 sm:h-16 sm:w-16"
                @click="handleAddMembers"
            >
                <Icon icon="mdi:plus" class="text-[28px] sm:text-[32px]" />
            </button>

            <!-- Add Members Modal -->
            <div
                v-if="showAddMembersModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4 backdrop-blur-sm"
                @click.self="showAddMembersModal = false"
            >
                <Card class="w-full max-w-2xl overflow-hidden p-0 shadow-2xl">
                    <!-- Modal Header -->
                    <div class="bg-white px-6 py-4 !border-none">
                        <div class="mb-1 text-center text-[12px] text-gray-500">
                            Access managed by team under Organization
                        </div>
                        <h3 class="text-center text-[18px] font-semibold text-gray-900">Add members to this event</h3>
                    </div>

                    <!-- Modal Body -->
                    <div class="flex gap-6 h-[400px] p-6 ring-0">
                        <!-- Left Side - Team Selection -->
                        <div class="w-2/4 rounded-2xl overflow-y-auto shadow-inner p-6 space-y-3 h-full border-gray-200 bg-[#EEEBEB]">
                            <div class="space-y-2">
                                <button
                                    v-for="team in organization.teams"
                                    :key="team.id"
                                    @click="selectTeam(team.id)"
                                    :class="[
                                        'flex w-full items-center justify-between rounded-lg bg-white border-2 p-3 text-left transition-all',
                                        selectedTeam === team.id
                                            ? 'border-[#903481] bg-white'
                                            : isTeamSelected(team.id)
                                            ? 'border-purple-300 bg-purple-50/50'
                                            : 'border-gray-200 hover:border-gray-300'
                                    ]"
                                >
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2">
                                            <p class="text-[13px] font-medium text-gray-900">{{ team.name }}</p>
                                            <span
                                                v-if="isTeamFullySelected(team.id)"
                                                class="rounded-full bg-purple-100 px-2 py-0.5 text-[10px] font-medium text-purple-700"
                                            >
                                                All selected
                                            </span>
                                        </div>
                                        <p class="mt-0.5 text-[11px] text-gray-500">
                                            {{ getTeamSelectionCount(team.id) }}/{{ team.members.length }} {{ getTeamSelectionCount(team.id) === 1 ? 'participant' : 'participants' }} selected
                                        </p>
                                    </div>
                                    <input
                                        type="checkbox"
                                        :checked="isTeamSelected(team.id)"
                                        class="h-4 w-4 shrink-0 rounded border-gray-300 text-purple-600"
                                        readonly
                                    />
                                </button>
                            </div>
                        </div>

                        <!-- Right Side - Member List -->
                        <div class="flex-1 p-4 bg-white rounded-2xl border-2 border-[#903481]">
                            <div v-if="currentTeam" class="mb-3">
                                <h4 class="text-[13px] font-semibold text-gray-900">{{ currentTeam.name }}</h4>
                                <p class="text-[11px] text-gray-500">{{ selectedMembers.size }} {{ selectedMembers.size === 1 ? 'Member' : 'Members' }} selected</p>
                            </div>

                            <!-- Select All Checkbox -->
                            <div v-if="currentTeam && currentTeam.members.length > 0" class="mb-3">
                                <button
                                    @click="toggleAllMembers"
                                    class="flex w-full items-center gap-2 rounded-lg bg-white px-3 py-2 text-left transition-all hover:bg-gray-50"
                                >
                                    <input
                                        type="checkbox"
                                        :checked="isAllMembersSelected"
                                        class="h-4 w-4 rounded border-gray-300 text-purple-600"
                                        readonly
                                    />
                                    <span class="text-[12px] font-medium text-gray-700">
                                        {{ isAllMembersSelected ? 'Deselect All' : 'Select All' }}
                                    </span>
                                </button>
                            </div>

                            <div class="space-y-2">
                                <button
                                    v-for="member in currentTeam?.members || []"
                                    :key="member.id"
                                    @click="toggleMember(member.id)"
                                    class="flex w-full items-center gap-3 rounded-lg bg-white p-3 transition-all hover:shadow-sm"
                                >
                                    <div v-if="member.avatar" class="h-10 w-10 overflow-hidden rounded-full">
                                        <img :src="member.avatar" :alt="member.name" class="h-full w-full object-cover" />
                                    </div>
                                    <div
                                        v-else
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-black text-[12px] font-semibold lowercase text-white"
                                    >
                                        {{ getInitials(member.name).toLowerCase() }}
                                    </div>
                                    <div class="min-w-0 flex-1 text-left">
                                        <p class="truncate text-[13px] font-medium text-gray-900">{{ member.name }}</p>
                                        <p class="truncate text-[11px] text-gray-500">
                                            {{ member.role ? member.role.replace('_', ' ') : 'Team Member' }}
                                        </p>
                                    </div>
                                    <input
                                        type="checkbox"
                                        :checked="selectedMembers.has(member.id)"
                                        class="h-4 w-4 rounded border-gray-300 text-purple-600"
                                        readonly
                                    />
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="flex items-center justify-between border-none bg-white px-6 py-4">
                        <Button type="button" variant="outline" @click="showAddMembersModal = false" class="text-[13px]">
                            Cancel
                        </Button>
                        <Button
                            type="button"
                            variant="primary"
                            class="bg-eventlink"
                            @click="submitMembers"
                        >
                            Select Executors
                        </Button>
                    </div>
                </Card>
            </div>

            <!-- Invite Organization Modal -->
            <div
                v-if="showInviteModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-sm"
                @click.self="showInviteModal = false"
            >
                <Card class="w-full max-w-md p-6 shadow-2xl sm:p-8">
                    <div class="mb-4 flex items-center justify-between sm:mb-6">
                        <h3 class="text-lg font-semibold text-gray-900 sm:text-[20px]">Invite External Organization</h3>
                        <button @click="showInviteModal = false" class="text-gray-400 transition-colors hover:text-gray-600">
                            <Icon icon="mdi:close" class="text-[20px] sm:text-[24px]" />
                        </button>
                    </div>

                    <form @submit.prevent="submitInvite" class="space-y-4 sm:space-y-5">
                        <div>
                            <label class="mb-1.5 block text-[12px] font-medium text-gray-700 sm:mb-2 sm:text-[13px]">Organization Name</label>
                            <Input
                                v-model="inviteForm.organization_name"
                                placeholder="Enter organization name"
                                class="text-[13px] sm:text-[14px]"
                                required
                            />
                        </div>

                        <div>
                            <label class="mb-1.5 block text-[12px] font-medium text-gray-700 sm:mb-2 sm:text-[13px]">Organization ID</label>
                            <Input
                                v-model="inviteForm.organization_id"
                                placeholder="Enter organization ID (UUID)"
                                class="text-[13px] sm:text-[14px]"
                                required
                            />
                            <p class="mt-1 text-[10px] text-gray-500 sm:mt-1.5 sm:text-[11px]">
                                Contact the organization for their unique ID
                            </p>
                        </div>

                        <div class="flex justify-end gap-2 pt-3 sm:gap-3 sm:pt-4">
                            <Button type="button" variant="outline" @click="showInviteModal = false" class="text-[12px] sm:text-[13px]">
                                Cancel
                            </Button>
                            <Button
                                type="submit"
                                variant="primary"
                                class="bg-eventlink"
                                :disabled="inviteForm.processing"
                            >
                                {{ inviteForm.processing ? 'Sending...' : 'Send Invitation' }}
                            </Button>
                        </div>
                    </form>
                </Card>
            </div>

            <!-- Change Approver Modal -->
            <div
                v-if="showChangeApproverModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-sm"
                @click.self="cancelApproverChange"
            >
                <Card class="w-full max-w-3xl overflow-hidden p-0 shadow-2xl">
                    <!-- Modal Header -->
                    <div class="border-b border-gray-200 bg-white px-8 py-6">
                        <div class="mt-3 text-center text-[11px] text-gray-400">
                            Only the primary owner, a co-owner, or an admin can be the approver
                        </div>
                        <h3 class="text-center text-[28px] font-medium text-gray-900" style="font-family: 'Rubik', sans-serif; font-weight: 500;">Change Approver</h3>
                    </div>

                    <!-- Modal Body -->
                    <div class="max-h-[500px] overflow-y-auto bg-white p-8">
                        <div class="grid grid-cols-2 gap-0 bg-blue-50 rounded-2xl p-6">
                            <!-- Left Column: Primary Owner & Co-Owner -->
                            <div class="space-y-6 border-2 rounded-2xl bg-white border-gray-700 p-6">
                                <!-- Primary Owner Section -->
                                <div v-if="primaryOwners.length > 0">
                                    <h4 class="mb-4 text-[11px] font-semibold text-gray-600">Primary Owner</h4>
                                    <div class="space-y-3">
                                        <button
                                            v-for="user in primaryOwners"
                                            :key="user.id"
                                            @click="selectApprover(user)"
                                            :class="[
                                                'flex w-full items-center gap-3 rounded-lg border p-3 text-left transition-all',
                                                selectedApprover?.id === user.id
                                                    ? 'border-none bg-blue-50'
                                                    : 'border-none bg-white hover:border-gray-300'
                                            ]"
                                        >
                                            <div v-if="user.avatar" class="h-10 w-10 overflow-hidden rounded-full">
                                                <img :src="user.avatar" :alt="user.name" class="h-full w-full object-cover" />
                                            </div>
                                            <div
                                                v-else
                                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-black text-[11px] font-semibold lowercase text-white"
                                            >
                                                {{ getInitials(user.name).toLowerCase() }}
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <p class="truncate text-[12px] font-semibold text-gray-900">{{ user.name }}</p>
                                                <p class="truncate text-[10px] text-gray-500">{{ user.title || 'Primary Owner' }}</p>
                                            </div>
                                            <div class="shrink-0 rounded-md bg-eventlink p-1.5 text-white">
                                                <Icon icon="mdi:account" class="text-[14px]" />
                                            </div>
                                        </button>
                                    </div>
                                </div>

                                <!-- Co-Owner Section -->
                                <div v-if="coOwners.length > 0">
                                    <h4 class="mb-4 text-[11px] font-semibold text-gray-600">Co-Owner</h4>
                                    <div class="space-y-3">
                                        <button
                                            v-for="user in coOwners"
                                            :key="user.id"
                                            @click="selectApprover(user)"
                                            :class="[
                                                'flex w-full items-center gap-3 rounded-lg border p-3 text-left transition-all',
                                                selectedApprover?.id === user.id
                                                    ? 'border-purple-600 bg-purple-50'
                                                    : 'border-gray-200 bg-white hover:border-gray-300'
                                            ]"
                                        >
                                            <div v-if="user.avatar" class="h-10 w-10 overflow-hidden rounded-full">
                                                <img :src="user.avatar" :alt="user.name" class="h-full w-full object-cover" />
                                            </div>
                                            <div
                                                v-else
                                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-black text-[11px] font-semibold lowercase text-white"
                                            >
                                                {{ getInitials(user.name).toLowerCase() }}
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <p class="truncate text-[12px] font-semibold text-gray-900">{{ user.name }}</p>
                                                <p class="truncate text-[10px] text-gray-500">{{ user.title || 'Co-Owner' }}</p>
                                            </div>
                                            <div class="shrink-0 rounded-md bg-purple-600 p-1.5 text-white">
                                                <Icon icon="mdi:account" class="text-[14px]" />
                                            </div>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Right Column: Admin -->
                            <div class="p-6">
                                <div v-if="admins.length > 0">
                                    <h4 class="mb-4 text-[11px] font-semibold text-gray-600">Admin</h4>
                                    <div class="space-y-3">
                                        <button
                                            v-for="user in admins"
                                            :key="user.id"
                                            @click="selectApprover(user)"
                                            :class="[
                                                'flex w-full items-center gap-3 rounded-lg border p-3 text-left transition-all',
                                                selectedApprover?.id === user.id
                                                    ? 'border-purple-600 bg-purple-50'
                                                    : 'border-gray-200 bg-white hover:border-gray-300'
                                            ]"
                                        >
                                            <div v-if="user.avatar" class="h-10 w-10 overflow-hidden rounded-full">
                                                <img :src="user.avatar" :alt="user.name" class="h-full w-full object-cover" />
                                            </div>
                                            <div
                                                v-else
                                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-black text-[11px] font-semibold lowercase text-white"
                                            >
                                                {{ getInitials(user.name).toLowerCase() }}
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <p class="truncate text-[12px] font-semibold text-gray-900">{{ user.name }}</p>
                                                <p class="truncate text-[10px] text-gray-500">{{ user.title || 'Admin' }}</p>
                                            </div>
                                            <div class="shrink-0 rounded-md bg-purple-600 p-1.5 text-white">
                                                <Icon icon="mdi:account" class="text-[14px]" />
                                            </div>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="flex items-center justify-between border-t border-gray-200 bg-white px-8 py-5">
                        <Button type="button" variant="outline" @click="cancelApproverChange" class="text-[12px]">
                            Cancel
                        </Button>
                        <Button
                            type="button"
                            variant="primary"
                            class="bg-eventlink"
                            @click="submitApproverChange"
                            :disabled="!selectedApprover"
                        >
                            Select Approver
                        </Button>
                    </div>
                </Card>
            </div>
        </div>
    </OrganiserLayout>
</template>
