<?php

namespace App\Http\Resources;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A task as the dashboard, project board and My Tasks show it.
 *
 * @mixin Task
 */
class TaskResource extends JsonResource
{
    /** Whether to say what the current user may do with the task. */
    private bool $abilities = false;

    /** Whether to say only if they may delete it, for lists. */
    private bool $deleteAbility = false;

    /**
     * Include `can` (update, delete). Off for lists, where checking update
     * would cost a query per task.
     */
    public function withAbilities(): static
    {
        $this->abilities = true;

        return $this;
    }

    /**
     * Include `can.delete` only. Lists use this: everyone who can see a
     * listed task can update it, and the delete check needs no query once
     * the task's project is loaded.
     */
    public function withDeleteAbility(): static
    {
        $this->deleteAbility = true;

        return $this;
    }

    /**
     * Tasks for a list, each saying whether the user may delete it.
     *
     * @param  iterable<Task>  $tasks  with their project loaded
     */
    public static function listWithDeleteAbility(iterable $tasks): AnonymousResourceCollection
    {
        $collection = static::collection($tasks);
        $collection->collection->each(fn (self $task) => $task->withDeleteAbility());

        return $collection;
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
                'color' => $this->project->color,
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
            'labels' => LabelResource::collection($this->whenLoaded('labels')),
            'attachments' => TaskAttachmentResource::collection($this->whenLoaded('attachments')),
            'attachments_count' => $this->whenCounted('attachments'),
            'comments_count' => $this->whenCounted('comments'),
            'checklist' => ChecklistItemResource::collection($this->whenLoaded('checklistItems')),
            'checklist_total' => $this->whenHas('checklist_total'),
            'checklist_done' => $this->whenHas('checklist_done'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'can' => $this->when($this->abilities || $this->deleteAbility, fn () => [
                ...$this->abilities ? ['update' => (bool) $request->user()?->can('update', $this->resource)] : [],
                'delete' => (bool) $request->user()?->can('delete', $this->resource),
            ]),
        ];
    }
}
