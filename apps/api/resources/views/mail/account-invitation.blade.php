<x-mail::message>
# Join Tasklane

{{ $inviter }} invited you to Tasklane, where your team plans and tracks its tasks. Choose your name and a password to get started.

<x-mail::button :url="$url">
Accept the invitation
</x-mail::button>

The link works once, for {{ $days }} days.

If you weren't expecting this, you can ignore this email.

Thanks,<br>
Tasklane
</x-mail::message>
