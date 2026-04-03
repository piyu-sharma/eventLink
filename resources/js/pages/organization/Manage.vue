<script setup lang="ts">
import OrganizationController from '@/actions/App/Http/Controllers/OrganizationController';
import TeamController from '@/actions/App/Http/Controllers/TeamController';
import CreateTeamModal from '@/components/features/organization/CreateTeamModal.vue';
import EditTeamModal from '@/components/features/organization/EditTeamModal.vue';
import EditAdminPermissionsModal from '@/components/features/organization/EditAdminPermissionsModal.vue';
import DraggableTeamCard from '@/components/features/organization/DraggableTeamCard.vue';
import InvitationSuccessModal from '@/components/features/organization/InvitationSuccessModal.vue';
import InviteAdminModal from '@/components/features/organization/InviteAdminModal.vue';
import InviteCoOwnerModal from '@/components/features/organization/InviteCoOwnerModal.vue';
import InviteOrganizationMembersModal from '@/components/features/organization/InviteOrganizationMembersModal.vue';
import InviteTeamMembersModal from '@/components/features/organization/InviteTeamMembersModal.vue';
import MemberCard from '@/components/features/organization/MemberCard.vue';
import TeamCard from '@/components/features/organization/TeamCard.vue';
import Avatar from '@/components/ui/Avatar.vue';
import ContactCardModal from '@/components/ui/Modal/ContactCardModal.vue';
import DeleteTeamModal from '@/components/features/organization/DeleteTeamModal.vue';
import { getInitials } from '@/composables/useInitials';
import OrganiserHomeLayout from '@/layouts/OrganiserHomeLayout.vue';
import type { OrganizationAuthorization, OrganizationMember, Team, TeamMember, TeamMemberMove, TeamsPageManagement } from '@/types';
import { Icon } from '@iconify/vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

// Props from backend
const props = defineProps<{
    organization: {
        id: number;
        name: string;
        slug: string;
        owner_id?: string;
    };
    canManage: boolean;
    management: TeamsPageManagement;
    members: TeamMember[];
    teams: Team[];
    authorizations: OrganizationAuthorization[];
    organizationMembers: OrganizationMember[];
}>();

const isCreateTeamModalOpen = ref(false);
const isInviteCoOwnerModalOpen = ref(false);
const isInviteAdminModalOpen = ref(false);
const isSuccessModalOpen = ref(false);
const successModalTitle = ref('');
const successModalSubtitle = ref('');

// Delete team modal state
const isDeleteModalOpen = ref(false);
const teamToDelete = ref<Team | null>(null);
const isDeleting = ref(false);

// Invite team members modal state
const isInviteTeamMembersModalOpen = ref(false);
const teamForInvite = ref<Team | null>(null);

// Invite organization members modal state
const isInviteOrgMembersModalOpen = ref(false);

// Contact card modal state
const isContactCardModalOpen = ref(false);
const selectedUserId = ref<string | null>(null);

// Edit team modal state
const isEditTeamModalOpen = ref(false);
const teamToEdit = ref<Team | null>(null);

// Edit admin permissions modal state
const isEditPermissionsModalOpen = ref(false);
const adminToEdit = ref<{ id: string; name: string; email?: string; avatar?: string; role: string } | null>(null);

const openContactCard = (userId: string) => {
    selectedUserId.value = userId;
    isContactCardModalOpen.value = true;
};

// Edit mode state
const isEditMode = ref(false);
const localTeams = ref<Team[]>([]);
const originalTeams = ref<Team[]>([]);
const isSaving = ref(false);

// Primary owner ID (from management data)
const primaryOwnerId = computed(() => props.management.owner?.id);

// Initialize local teams when entering edit mode
const toggleEditMode = () => {
    if (!isEditMode.value) {
        // Entering edit mode - create deep copy of teams
        localTeams.value = JSON.parse(JSON.stringify(props.teams));
        originalTeams.value = JSON.parse(JSON.stringify(props.teams));
    }
    isEditMode.value = !isEditMode.value;
};

const cancelEditMode = () => {
    isEditMode.value = false;
    localTeams.value = [];
    originalTeams.value = [];
};

// Update members for a specific team
const updateTeamMembers = (teamId: string, members: TeamMember[]) => {
    const teamIndex = localTeams.value.findIndex((t) => t.id === teamId);
    if (teamIndex !== -1) {
        localTeams.value[teamIndex].members = members;
    }
};

// Calculate moves by comparing original and current state
const calculateMoves = (): TeamMemberMove[] => {
    const moves: TeamMemberMove[] = [];

    // Build a map of original member positions
    const originalPositions = new Map<string, string>();
    for (const team of originalTeams.value) {
        for (const member of team.members) {
            originalPositions.set(member.id, team.id);
        }
    }

    // Check current positions against original
    for (const team of localTeams.value) {
        for (const member of team.members) {
            const originalTeamId = originalPositions.get(member.id);
            if (originalTeamId && originalTeamId !== team.id) {
                moves.push({
                    userId: member.id,
                    fromTeamId: originalTeamId,
                    toTeamId: team.id,
                });
            }
        }
    }

    return moves;
};

// Save changes
const saveChanges = () => {
    const moves = calculateMoves();
    if (moves.length === 0) {
        isEditMode.value = false;
        return;
    }

    isSaving.value = true;
    router.post(
        TeamController.moveMembers.url(props.organization),
        { moves },
        {
            onSuccess: () => {
                isEditMode.value = false;
                localTeams.value = [];
                originalTeams.value = [];
            },
            onFinish: () => {
                isSaving.value = false;
            },
        },
    );
};

const handleTeamCreated = () => {
    successModalTitle.value = 'Team created!';
    successModalSubtitle.value = 'Invite members to execute and work in this team.';
    isSuccessModalOpen.value = true;
    router.reload();
};

const handleCoOwnerInvited = () => {
    successModalTitle.value = 'Invitation sent!';
    successModalSubtitle.value = 'Wait for the co-owner(s) to respond and onboard.';
    isSuccessModalOpen.value = true;
    router.reload();
};

const handleAdminInvited = () => {
    successModalTitle.value = 'Invitation sent!';
    successModalSubtitle.value = 'Wait for the admin(s) to respond and onboard.';
    isSuccessModalOpen.value = true;
    router.reload();
};

// Delete team handlers
const openDeleteModal = (team: Team) => {
    teamToDelete.value = team;
    isDeleteModalOpen.value = true;
};

const handleDeleteTeam = () => {
    if (!teamToDelete.value) return;

    isDeleting.value = true;
    router.delete(TeamController.destroy.url({ organization: props.organization, team: teamToDelete.value }), {
        onSuccess: () => {
            isDeleteModalOpen.value = false;
            teamToDelete.value = null;
        },
        onFinish: () => {
            isDeleting.value = false;
        },
    });
};

// Invite team members handlers
const openInviteTeamMembersModal = (team: Team) => {
    teamForInvite.value = team;
    isInviteTeamMembersModalOpen.value = true;
};

const handleTeamMembersInvited = (message: string) => {
    successModalTitle.value = 'Success!';
    successModalSubtitle.value = message;
    isSuccessModalOpen.value = true;
    router.reload();
};

const handleTeamMembersError = (message: string) => {
    successModalTitle.value = 'Error';
    successModalSubtitle.value = message;
    isSuccessModalOpen.value = true;
    // Reload to get fresh team data
    router.reload();
};

// Invite organization members handler
const handleOrgMembersInvited = (message: string) => {
    successModalTitle.value = 'Success!';
    successModalSubtitle.value = message;
    isSuccessModalOpen.value = true;
    router.reload();
};

// Edit team access handler
const handleEditTeamAccess = (team: Team) => {
    teamToEdit.value = team;
    isEditTeamModalOpen.value = true;
};

const handleTeamUpdated = () => {
    successModalTitle.value = 'Team updated!';
    successModalSubtitle.value = 'Team access settings have been saved.';
    isSuccessModalOpen.value = true;
    router.reload();
};

// Edit admin permissions handler
const handleEditAdminPermissions = (admin: { id: string; name: string; email?: string; avatar?: string }) => {
    adminToEdit.value = { ...admin, role: 'admin' };
    isEditPermissionsModalOpen.value = true;
};

const handlePermissionsUpdated = () => {
    successModalTitle.value = 'Permissions updated!';
    successModalSubtitle.value = 'Admin permissions have been saved.';
    isSuccessModalOpen.value = true;
    router.reload();
};
</script>

<template>
    <Head :title="`${organization.name} - Manage`" />

    <OrganiserHomeLayout :organization="organization">
        <!-- Page Header with Back Navigation -->
        <div class="-mx-4 mb-8 flex flex-wrap items-center gap-[10px] px-4 py-[10px] sm:-mx-8 sm:px-8 md:-mx-12 md:px-12 lg:-mx-[80px] lg:px-[80px]">
            <Link :href="OrganizationController.index.url()" class="transition-opacity hover:opacity-70">
                <Icon icon="mdi:keyboard-return" class="h-[24px] w-[24px] text-black" />
            </Link>
            <h1 class="text-[24px] font-medium text-black sm:text-[28px] md:text-[32px]">{{ organization.name }}</h1>
            <Icon icon="mdi:people" class="h-[38px] w-[38px] text-black" />
        </div>

        <!-- Management Section -->
        <div class="flex flex-col gap-[40px]">
            <!-- Section Header -->
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <h2 class="text-[20px] font-normal text-black sm:text-[22px] md:text-[24px]">Management</h2>
            </div>

            <!-- Content Grid (Light Blue Container) -->
            <div class="flex flex-col gap-5 xl:flex-row">
                <div class="flex flex-col gap-4 rounded-[20px] bg-[#EFF6FF] p-4 sm:p-[20px] md:flex-row md:gap-[20px] xl:flex-[3]">
                    <!-- Left Column: Owner Cards -->
                    <div class="flex flex-1 flex-col gap-4 md:gap-[20px]">
                        <!-- Primary Owner Card -->
                        <TeamCard
                            title="Primary Owner"
                            :show-menu="false"
                        >
                            <MemberCard
                                v-if="management.owner"
                                :user-id="String(management.owner.id)"
                                :name="management.owner.name"
                                :title="management.owner.title ?? undefined"
                                :avatar="management.owner.avatar ?? undefined"
                                @view-profile="openContactCard"
                            />
                        </TeamCard>

                        <!-- Co-Owner Card -->
                        <TeamCard
                            title="Co-Owner"
                            :member-count="management.coOwner ? 1 : 0"
                            :invite-button-label="canManage ? 'Invite Co-Owner' : undefined"
                            :show-menu="false"
                            @invite-members="isInviteCoOwnerModalOpen = true"
                        >
                            <MemberCard
                                v-if="management.coOwner"
                                :user-id="String(management.coOwner.id)"
                                :name="management.coOwner.name"
                                :title="management.coOwner.title ?? undefined"
                                :avatar="management.coOwner.avatar ?? undefined"
                                @view-profile="openContactCard"
                            />
                        </TeamCard>
                    </div>

                    <!-- Middle Column: Admin Card -->
                    <div class="flex-1">
                        <TeamCard
                            title="Admin"
                            :member-count="management.admins.length"
                            :invite-button-label="canManage ? 'Invite Admin' : undefined"
                            :show-menu="false"
                            @invite-members="isInviteAdminModalOpen = true"
                        >
                            <MemberCard
                                v-for="(admin, index) in management.admins"
                                :key="admin.id"
                                :user-id="String(admin.id)"
                                :name="admin.name"
                                :title="admin.title ?? undefined"
                                :avatar="admin.avatar ?? undefined"
                                :show-divider="index > 0"
                                @view-profile="openContactCard"
                            />
                        </TeamCard>
                    </div>
                </div>
                <!-- Organization Members Grid -->
                <div class="flex flex-col gap-[15px] rounded-[20px] bg-[#EFF6FF] p-4 sm:p-[20px] xl:flex-1">
                    <!-- Header -->
                    <div class="flex items-start justify-between">
                        <h3 class="text-[18px] font-normal text-black">Organization Members ({{ members.length }})</h3>
                        <UDropdownMenu
                            v-if="canManage"
                            :items="[
                                {
                                    label: 'Invite Members',
                                    icon: 'heroicons:user-plus-20-solid',
                                    onSelect: () => (isInviteOrgMembersModalOpen = true),
                                },
                            ]"
                        >
                            <button type="button" class="transition-opacity hover:opacity-70">
                                <Icon icon="mdi:dots-vertical" class="h-[25px] w-[25px] text-black" />
                            </button>
                        </UDropdownMenu>
                    </div>

                    <!-- Avatar Grid -->
                    <div v-if="members.length > 0" class="flex flex-wrap gap-[10px]">
                        <Avatar
                            v-for="member in members"
                            :key="member.id"
                            :src="member.avatar ?? undefined"
                            :text="getInitials(member.name)"
                            class="h-[55px] w-[55px] bg-white text-lg"
                        />
                    </div>

                    <!-- Invite button (bottom right, only when empty) -->
                    <div v-if="canManage && members.length === 0" class="mt-4 flex justify-end">
                        <button
                            type="button"
                            aria-label="Invite Members"
                            class="flex items-center gap-2 rounded-[8px] bg-[#77cbdb] px-[10px] py-[5px] shadow-[0px_5px_20px_0px_rgba(0,0,0,0.1)] transition-opacity hover:opacity-80"
                            @click="isInviteOrgMembersModalOpen = true"
                        >
                            <Icon icon="mdi:person-add" class="h-[18px] w-[18px] text-white" />
                            <span class="text-[14px] font-normal text-white">Invite Members</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Execution Section -->
            <div class="flex flex-col gap-[40px]">
                <!-- Section Header -->
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <h2 class="text-[20px] font-normal text-black sm:text-[22px] md:text-[24px]">Execution</h2>
                    <div v-if="canManage" class="flex flex-wrap items-center gap-2 sm:gap-3 md:gap-[20px]">
                        <!-- Cancel Button (visible only in edit mode) -->
                        <button
                            v-if="isEditMode"
                            class="flex items-center gap-1 rounded-[8px] bg-gray-200 px-2 py-1 shadow-[0px_5px_20px_0px_rgba(0,0,0,0.1)] transition-opacity hover:opacity-80 sm:gap-[5px] sm:px-[10px] sm:py-[5px]"
                            @click="cancelEditMode"
                        >
                            <Icon icon="mdi:close" class="h-[14px] w-[14px] text-black sm:h-[18px] sm:w-[18px]" />
                            <span class="text-[14px] font-normal text-black sm:text-[16px]">Cancel</span>
                        </button>
                        <!-- Move Members / Done Moving Button -->
                        <button
                            class="flex items-center gap-1 rounded-[8px] px-2 py-1 shadow-[0px_5px_20px_0px_rgba(0,0,0,0.1)] transition-opacity hover:opacity-80 sm:gap-[5px] sm:px-[10px] sm:py-[5px]"
                            :class="isEditMode ? 'bg-accent' : 'bg-[#D9D9D9]'"
                            :disabled="isSaving"
                            @click="isEditMode ? saveChanges() : toggleEditMode()"
                        >
                            <Icon v-if="isSaving" icon="mdi:loading" class="h-[14px] w-[14px] animate-spin text-black sm:h-[18px] sm:w-[18px]" />
                            <Icon v-else-if="isEditMode" icon="mdi:check" class="h-[14px] w-[14px] text-black sm:h-[18px] sm:w-[18px]" />
                            <Icon v-else icon="mdi:pencil" class="h-[14px] w-[14px] text-black sm:h-[18px] sm:w-[18px]" />
                            <span class="text-[14px] font-normal text-black sm:text-[16px]">
                                {{ isSaving ? 'Saving...' : isEditMode ? 'Done Moving' : 'Move Members' }}
                            </span>
                        </button>
                        <!-- Create a New Team Button (hidden in edit mode) -->
                        <button
                            v-if="!isEditMode"
                            class="flex items-center gap-1 rounded-[8px] bg-accent px-2 py-1 shadow-[0px_5px_20px_0px_rgba(0,0,0,0.1)] transition-opacity hover:opacity-80 sm:gap-[5px] sm:px-[10px] sm:py-[5px]"
                            @click="isCreateTeamModalOpen = true"
                        >
                            <span class="text-[14px] font-normal text-black sm:text-[16px]">Create a New Team</span>
                            <span class="text-[20px] leading-none font-medium text-black sm:text-[24px]">+</span>
                        </button>
                    </div>
                </div>

                <!-- Teams Grid - Edit Mode (Draggable) -->
                <div v-if="isEditMode" class="columns-1 gap-[20px] md:columns-2 lg:columns-3 xl:columns-4">
                    <div v-for="team in localTeams" :key="team.id" class="mb-[20px] break-inside-avoid">
                        <DraggableTeamCard
                            :team="team"
                            :primary-owner-id="primaryOwnerId"
                            @update:members="(members) => updateTeamMembers(team.id, members)"
                        />
                    </div>
                </div>

                <!-- Teams Grid - Normal Mode (Masonry/Bento Layout) -->
                <div v-else-if="teams.length > 0" class="columns-1 gap-[20px] md:columns-2 lg:columns-3 xl:columns-4">
                    <div v-for="team in teams" :key="team.id" class="mb-[20px] break-inside-avoid">
                        <TeamCard
                            :title="team.name"
                            :member-count="team.members.length"
                            :pending-invitations-count="team.pending_invitations_count"
                            :team-id="team.id"
                            :is-core-team="team.is_core_team"
                            :can-update="team.can?.update !== false"
                            @edit-access="handleEditTeamAccess(team)"
                            @delete="openDeleteModal(team)"
                            @invite-members="openInviteTeamMembersModal(team)"
                        >
                            <!-- Member List -->
                            <div class="flex flex-col">
                                <MemberCard
                                    v-for="(member, index) in team.members"
                                    :key="member.id"
                                    :user-id="String(member.id)"
                                    :name="member.name"
                                    :title="member.title ?? undefined"
                                    :avatar="member.avatar ?? undefined"
                                    :show-divider="index > 0"
                                    @view-profile="openContactCard"
                                />
                            </div>
                        </TeamCard>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create Team Modal -->
        <CreateTeamModal
            v-model:open="isCreateTeamModalOpen"
            :organization-slug="organization.slug"
            :authorizations="authorizations"
            @success="handleTeamCreated"
        />

        <!-- Edit Team Modal -->
        <EditTeamModal
            v-model:open="isEditTeamModalOpen"
            :organization-slug="organization.slug"
            :authorizations="authorizations"
            :team="teamToEdit"
            @success="handleTeamUpdated"
        />

        <!-- Invite Co-Owner Modal -->
        <InviteCoOwnerModal v-model:open="isInviteCoOwnerModalOpen" :organization-slug="organization.slug" @success="handleCoOwnerInvited" />

        <!-- Invite Admin Modal -->
        <InviteAdminModal v-model:open="isInviteAdminModalOpen" :organization-slug="organization.slug" @success="handleAdminInvited" />

        <!-- Edit Admin Permissions Modal -->
        <EditAdminPermissionsModal
            v-model:open="isEditPermissionsModalOpen"
            :organization-slug="organization.slug"
            :member="adminToEdit"
            @success="handlePermissionsUpdated"
        />

        <!-- Success Modal -->
        <InvitationSuccessModal v-model:open="isSuccessModalOpen" :title="successModalTitle" :subtitle="successModalSubtitle" />

        <!-- Delete Team Confirmation Modal -->
        <DeleteTeamModal
            v-model:open="isDeleteModalOpen"
            :team="teamToDelete"
            :management="management"
            :loading="isDeleting"
            @confirm="handleDeleteTeam"
        />

        <!-- Invite Team Members Modal -->
        <InviteTeamMembersModal
            v-if="teamForInvite"
            v-model:open="isInviteTeamMembersModalOpen"
            :organization-slug="organization.slug"
            :team-id="teamForInvite.id"
            :team-name="teamForInvite.name"
            :organization-members="organizationMembers"
            @success="handleTeamMembersInvited"
            @error="handleTeamMembersError"
        />

        <!-- Invite Organization Members Modal -->
        <InviteOrganizationMembersModal
            v-model:open="isInviteOrgMembersModalOpen"
            :organization-slug="organization.slug"
            :organization-name="organization.name"
            @success="handleOrgMembersInvited"
        />

        <!-- Contact Card Modal -->
        <ContactCardModal
            v-model:open="isContactCardModalOpen"
            :user-id="selectedUserId"
            :organization-slug="organization.slug"
        />
    </OrganiserHomeLayout>
</template>
