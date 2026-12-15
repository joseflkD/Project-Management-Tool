<x-mail::message>
# Join {{ $project->name }}

{{ $inviter }} invited you to work with them on **{{ $project->name }}** in Tasklane, where your team plans and tracks its tasks.

<x-mail::button :url="$url">
Accept the invitation
</x-mail::button>

If you don't have a Tasklane account yet, you'll create one with this email address first. The link works for {{ $days }} days.

If you weren't expecting this, you can ignore this email.

Thanks,<br>
Tasklane
</x-mail::message>
