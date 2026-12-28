<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Someone as admins see them on the Users page, with all their projects.
 *
 * @mixin User
 */
class ManagedUserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->is_admin ? 'admin' : 'member',
            'customers' => $this->customerAccess(),
            'is_me' => $this->id === $request->user()->id,
            'status' => match (true) {
                $this->isInvited() => 'invited',
                $this->isDeactivated() => 'deactivated',
                default => 'active',
            },
            'invited_at' => $this->invited_at?->toIso8601String(),
            'invitation_expired' => (bool) $this->invited_at?->addDays(User::INVITATION_DAYS)->isPast(),
            'last_active_at' => $this->last_active_at?->toIso8601String(),
            'projects' => $this->projects->map(fn ($project) => [
                'id' => $project->id,
                'name' => $project->name,
                'color' => $project->color,
                'role' => $project->pivot->role,
            ])->values(),
        ];
    }
}
