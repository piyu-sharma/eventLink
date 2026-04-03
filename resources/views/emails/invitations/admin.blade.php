<x-mail::message>
# You're Invited to Be an Admin of {{ $organizationName }}

You've been invited to become an admin of **{{ $organizationName }}** on {{ config('app.name') }}.

As an admin, you'll be able to:

- Invite and remove organization members
- Assign members to teams
- Create, edit, and archive teams
- Accept and manage event collaboration invitations
- Assign teams to events
- Configure event-level access for teams

<x-mail::button :url="$acceptUrl">
Accept Invitation
</x-mail::button>

This invitation will expire on **{{ $expiresAt->format('F j, Y \a\t g:i A') }}**.

If you didn't expect this invitation or have any questions, please disregard this email.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
