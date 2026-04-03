<x-mail::message>
# You're Invited to Join {{ $organizationName }}

You've been invited to join **{{ $organizationName }}** on {{ config('app.name') }}.

As an organization member, you'll be able to:

- Collaborate with other members on events
- Be assigned to teams for specific responsibilities
- Access organization resources and communications

<x-mail::button :url="$acceptUrl">
Accept Invitation
</x-mail::button>

This invitation will expire on **{{ $expiresAt->format('F j, Y \a\t g:i A') }}**.

If you didn't expect this invitation or have any questions, please disregard this email.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
