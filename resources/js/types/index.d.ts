import { InertiaLinkProps } from '@inertiajs/vue3';
import type { LucideIcon } from 'lucide-vue-next';
import type { Component } from 'vue';

export interface Auth {
    user: User;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon | Component;
    isActive?: boolean;
}

export type AppPageProps<T extends Record<string, unknown> = Record<string, unknown>> = T & {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    sidebarOpen: boolean;
};

export interface User {
    id: string;
    full_name: string;
    display_name: string;
    job_title?: string;
    organization?: string;
    based_location?: string;
    email: string;
    mobile?: string;
    avatar_path?: string;
    gender?: string;
    birthday?: string;
    theme?: string;
    onboarding_completed: boolean;
    card_variant?: string;
    card_color?: string;
    is_active: boolean;
    email_verified_at: string | null;
    active_organization_id: string | null;
    created_at: string;
    updated_at: string;
}

export interface Organization {
    id: string;
    organization_type_id: string;
    name: string;
    slug: string;
    description: string | null;
    logo_url: string | null;
    address: string | null;
    is_active: boolean;
    created_at: string;
    updated_at: string;
}

export interface UserOrganization extends Organization {
    events_count: number;
    members_count: number;
    role: 'owner' | 'co_owner' | 'admin' | 'member';
    last_accessed_at: string | null;
}

export interface TeamMember {
    id: string;
    name: string;
    title: string | null;
    avatar: string | null;
}

export interface Team {
    id: string;
    organization_id: string;
    name: string;
    description: string | null;
    is_core_team: boolean;
    members: TeamMember[];
    pending_invitations_count?: number;
    authorizations?: TeamModuleAccess[];
    can?: {
        update: boolean;
    };
}

export interface TeamsPageManagement {
    owner: TeamMember | null;
    coOwner: TeamMember | null;
    admins: TeamMember[];
}

export interface OrganizationAuthorization {
    id: string;
    code: string;
    name: string;
    description: string | null;
}

export interface TeamModuleAccess {
    authorization_id: string;
    permission_level: 'view' | 'edit';
}

export interface TeamMemberMove {
    userId: string;
    fromTeamId: string;
    toTeamId: string;
}

export interface OrganizationMember {
    id: string;
    name: string;
    email: string;
    avatar: string | null;
    title: string | null;
    role: 'owner' | 'co_owner' | 'admin' | 'member';
    teamIds: string[];
}

export interface SelectedMember {
    id?: string;
    email: string;
    name?: string;
    role?: string;
    isNew: boolean;
}

export type BreadcrumbItemType = BreadcrumbItem;

export type EventStatus = 'ongoing' | 'completed' | 'canceled';

export interface Event {
    id: string;
    name: string;
    slug: string;
    description: string | null;
    start_date: string | null;
    end_date: string | null;
    venue: string | null;
    status: EventStatus;
    is_public: boolean;
    attendees: number;
    cover_image: string | null;
    organization_id: string;
    organization_name: string;
    organization_slug: string;
    tickets_count?: number;
    orders_count?: number;
}

export interface EventsPageOrganization {
    id: string;
    name: string;
    slug: string;
}

export type InvolvementType = 'visitors' | 'external_teams' | 'sponsors' | 'speakers' | 'in_house_crew' | 'external_crew';

export type VenueType = 'formal_professional' | 'creative_casual' | 'performance_entertainment' | 'outdoor_unique' | 'commercial_expos' | 'social_lifestyle';

export interface Kpi {
    id: string;
    name: string;
    kpi_units: KpiUnit[];
}

export interface KpiUnit {
    id: string;
    name: string;
    symbol: string | null;
    kpi_id: string;
}

export interface EventMeasureInput {
    target_value: number | null;
    kpi_id: string;
    kpi_unit_id: string;
}

export interface CreateEventForm {
    organization_id: string;
    name: string;
    language: string;
    description: string;
    involvement_types: InvolvementType[];
    start_date: string;
    end_date: string;
    venue_type: string;
    capacity: number | null;
    location_details: string;
    location: {
        latitude: number | null;
        longitude: number | null;
        address: string;
    };
    measures: EventMeasureInput[];
}
