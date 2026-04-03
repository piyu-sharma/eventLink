<?php

namespace App\Enums;

enum OrganizationPermission: string
{
    // Organization Management
    case InviteMembers = 'invite_members';
    case RemoveMembers = 'remove_members';
    case AssignMembersToTeams = 'assign_members_to_teams';
    case CreateTeams = 'create_teams';
    case EditTeams = 'edit_teams';
    case DeleteTeams = 'delete_teams';
    case InviteAdmins = 'invite_admins';
    case RemoveAdmins = 'remove_admins';

    // Event Management
    case ManageEventCollaborations = 'manage_event_collaborations';
    case AssignTeamsToEvents = 'assign_teams_to_events';
    case ConfigureTeamEventAccess = 'configure_team_event_access';
    case ExportAnalytics = 'export_analytics';

    // External Stakeholder Management
    case ManageExternalStakeholders = 'manage_external_stakeholders';
    case ManageSharedFiles = 'manage_shared_files';

    // Owner/Co-Owner Only (not assignable to admins)
    case InviteCoOwners = 'invite_co_owners';
    case RemoveCoOwners = 'remove_co_owners';
    case ViewBilling = 'view_billing';
    case ManageBilling = 'manage_billing';
    case DeleteOrganization = 'delete_organization';
    case TransferOwnership = 'transfer_ownership';
    case ManageModuleConfigurations = 'manage_module_configurations';

    /**
     * Get permissions that can be assigned to admins.
     *
     * @return array<OrganizationPermission>
     */
    public static function adminAssignablePermissions(): array
    {
        return [
            self::InviteMembers,
            self::RemoveMembers,
            self::AssignMembersToTeams,
            self::CreateTeams,
            self::EditTeams,
            self::DeleteTeams,
            self::InviteAdmins,
            self::RemoveAdmins,
            self::ManageEventCollaborations,
            self::AssignTeamsToEvents,
            self::ConfigureTeamEventAccess,
            self::ExportAnalytics,
            self::ManageExternalStakeholders,
            self::ManageSharedFiles,
        ];
    }

    /**
     * Get permissions that only the owner can have.
     *
     * @return array<OrganizationPermission>
     */
    public static function ownerOnlyPermissions(): array
    {
        return [
            self::InviteCoOwners,
            self::RemoveCoOwners,
            self::ManageBilling,
            self::DeleteOrganization,
            self::TransferOwnership,
        ];
    }

    /**
     * Get permissions that co-owners have by default.
     *
     * @return array<OrganizationPermission>
     */
    public static function coOwnerDefaultPermissions(): array
    {
        return [
            // Organization Management
            self::InviteMembers,
            self::RemoveMembers,
            self::AssignMembersToTeams,
            self::CreateTeams,
            self::EditTeams,
            self::DeleteTeams,
            self::InviteAdmins,
            self::RemoveAdmins,

            // Event Management
            self::ManageEventCollaborations,
            self::AssignTeamsToEvents,
            self::ConfigureTeamEventAccess,
            self::ExportAnalytics,

            // External Stakeholder Management
            self::ManageExternalStakeholders,
            self::ManageSharedFiles,

            // Settings
            self::ViewBilling,
            self::ManageModuleConfigurations,
        ];
    }

    /**
     * Get human-readable label for the permission.
     */
    public function label(): string
    {
        return match ($this) {
            self::InviteMembers => 'Invite members',
            self::RemoveMembers => 'Remove members',
            self::AssignMembersToTeams => 'Assign members to teams',
            self::CreateTeams => 'Create teams',
            self::EditTeams => 'Edit teams',
            self::DeleteTeams => 'Delete teams',
            self::InviteAdmins => 'Invite admins',
            self::RemoveAdmins => 'Remove admins',
            self::ManageEventCollaborations => 'Manage event collaborations',
            self::AssignTeamsToEvents => 'Assign teams to events',
            self::ConfigureTeamEventAccess => 'Configure team event access',
            self::ExportAnalytics => 'Export analytics',
            self::ManageExternalStakeholders => 'Manage external stakeholders',
            self::ManageSharedFiles => 'Manage shared files',
            self::InviteCoOwners => 'Invite co-owners',
            self::RemoveCoOwners => 'Remove co-owners',
            self::ViewBilling => 'View billing',
            self::ManageBilling => 'Manage billing',
            self::DeleteOrganization => 'Delete organization',
            self::TransferOwnership => 'Transfer ownership',
            self::ManageModuleConfigurations => 'Manage module configurations',
        };
    }

    /**
     * Get the category for this permission.
     */
    public function category(): string
    {
        return match ($this) {
            self::InviteMembers,
            self::RemoveMembers,
            self::AssignMembersToTeams,
            self::CreateTeams,
            self::EditTeams,
            self::DeleteTeams,
            self::InviteAdmins,
            self::RemoveAdmins,
            self::InviteCoOwners,
            self::RemoveCoOwners => 'Organization Management',

            self::ManageEventCollaborations,
            self::AssignTeamsToEvents,
            self::ConfigureTeamEventAccess,
            self::ExportAnalytics => 'Event Management',

            self::ManageExternalStakeholders,
            self::ManageSharedFiles => 'External Stakeholder Management',

            self::ViewBilling,
            self::ManageBilling,
            self::DeleteOrganization,
            self::TransferOwnership,
            self::ManageModuleConfigurations => 'Organization Settings',
        };
    }
}
