<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A task as the dashboard, project board and My Tasks show it.
 *
 * @mixin \App\Models\Task
 */
class TaskResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'title' => $this->title,
            'type' => $this->type->value,
            'status' => $this->status->value,
            'status_label' => $this->status->getLabel(),
            'priority' => $this->priority->value,
            'story_points' => $this->story_points,
            'due_date' => $this->due_date?->format('M j'), // display text, e.g. "Mar 1"
            'due_on' => $this->due_date?->toDateString(),    // e.g. "2027-03-01", for sorting and grouping
            'completed_at' => $this->completed_at?->toIso8601String(),
            'project' => $this->whenLoaded('project', fn () => [
                'id' => $this->project->id,
                'name' => $this->project->name,
                'key' => $this->project->key,
            ]),
            'assignee' => $this->whenLoaded('assignee', fn () => $this->assignee ? [
                'id' => $this->assignee->id,
                'name' => $this->assignee->name,
                'avatar_url' => null,
            ] : null),
        ];
    }
}
