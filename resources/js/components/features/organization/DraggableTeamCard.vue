<script setup lang="ts">
import { computed } from 'vue';
import { VueDraggable } from 'vue-draggable-plus';
import TeamCard from '@/components/features/organization/TeamCard.vue';
import MemberCard from '@/components/features/organization/MemberCard.vue';
import type { Team, TeamMember } from '@/types';

const props = defineProps<{
    team: Team;
    primaryOwnerId?: string;
}>();

const emit = defineEmits<{
    (e: 'update:members', members: TeamMember[]): void;
}>();

// Computed with get/set is required for vue-draggable-plus v-model
const membersList = computed({
    get: () => props.team.members,
    set: (value) => emit('update:members', value),
});

const handleMove = (evt: any): boolean => {
    const member = evt.draggedContext?.element as TeamMember | undefined;
    if (!member) return true;
    // Prevent dragging primary owner from core team
    if (props.team.is_core_team && member.id === props.primaryOwnerId) {
        return false;
    }
    return true;
};
</script>

<template>
    <TeamCard
        :title="team.name"
        :member-count="team.members.length"
        :team-id="team.id"
        :is-core-team="team.is_core_team"
        :show-menu="false"
        :show-invite-button="false"
    >
        <VueDraggable
            v-model="membersList"
            group="team-members"
            :move="handleMove"

            :animation="200"
            ghost-class="opacity-50"
            class="flex flex-col min-h-[50px]"
        >
            <div
                v-for="(member, index) in membersList"
                :key="member.id"
                class="cursor-grab active:cursor-grabbing"
            >
                <MemberCard
                    :name="member.name"
                    :title="member.title ?? undefined"
                    :avatar="member.avatar ?? undefined"
                    :show-divider="index > 0"
                />
            </div>
        </VueDraggable>
    </TeamCard>
</template>
