<x-mail::message>
# You're Invited to Join {{ $teamName }}

You've been invited to join the **{{ $teamName }}** team at **{{ $organizationName }}** on {{ config('app.name') }}.

As a team member, you'll be able to:

- Collaborate with other team members on assigned events
- Access team-specific resources and communications
- Participate in event planning and execution

<x-mail::button :url="$acceptUrl">
Accept Invitation
</x-mail::button>

This invitation will expire on **{{ $expiresAt->format('F j, Y \a\t g:i A') }}**.

If you didn't expect this invitation or have any questions, please disregard this email.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
