<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Someone the current user shares projects with, and their workload in
 * those projects.
 *
 * @mixin User
 */
class TeamMemberResource extends JsonResource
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
            'active' => ! $this->isDeactivated(),
            'is_me' => $this->id === $request->user()->id,
            'projects' => $this->projects->map(fn ($project) => [
                'id' => $project->id,
                'name' => $project->name,
                'key' => $project->key,
                'color' => $project->color,
                'role' => $project->pivot->role,
            ])->values(),
            'open_tasks' => (int) $this->open_tasks_count,
            'overdue_tasks' => (int) $this->overdue_tasks_count,
            'done_recently' => (int) $this->done_recently_count, // last 14 days
        ];
    }
}
