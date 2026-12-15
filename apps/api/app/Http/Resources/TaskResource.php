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
    /** Whether to say what the current user may do with the task. */
    private bool $abilities = false;

    /**
     * Include `can` (update, delete). Off for lists, where it would cost
     * queries per task.
     */
    public function withAbilities(): static
    {
        $this->abilities = true;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'title' => $this->title,
            'description' => $this->description,
            'type' => $this->type->value,
            'type_label' => $this->type->getLabel(),
            'status' => $this->status->value,
            'status_label' => $this->status->getLabel(),
            'priority' => $this->priority->value,
            'priority_label' => $this->priority->getLabel(),
            'position' => $this->position,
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
            'reporter' => $this->whenLoaded('reporter', fn () => $this->reporter ? [
                'id' => $this->reporter->id,
                'name' => $this->reporter->name,
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'can' => $this->when($this->abilities, fn () => [
                'update' => (bool) $request->user()?->can('update', $this->resource),
                'delete' => (bool) $request->user()?->can('delete', $this->resource),
            ]),
        ];
    }
}
