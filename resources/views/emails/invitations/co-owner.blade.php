<x-mail::message>
# You're Invited to Co-Own {{ $organizationName }}

You've been invited to become a co-owner of **{{ $organizationName }}** on {{ config('app.name') }}.

As a co-owner, you'll have full administrative access to manage the organization, including:

- Managing team members and permissions
- Creating and managing events
- Accessing organization settings
- Viewing analytics and reports

<x-mail::button :url="$acceptUrl">
Accept Invitation
</x-mail::button>

This invitation will expire on **{{ $expiresAt->format('F j, Y \a\t g:i A') }}**.

If you didn't expect this invitation or have any questions, please disregard this email.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
