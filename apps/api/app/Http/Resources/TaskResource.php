<?php

namespace App\Http\Resources;

use App\Models\Task;
use App\Models\User;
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

    /** In lists, whether they may change it: worked out for the whole list at once. */
    private ?bool $editable = null;

    /**
     * Include `can` (update, delete), at the cost of a query.
     */
    public function withAbilities(): static
    {
        $this->abilities = true;

        return $this;
    }

    /**
     * Tasks from the user's own projects for a list, each with `can`. One
     * query for them all, instead of asking TaskPolicy about each.
     *
     * @param  iterable<Task>  $tasks  with their project loaded
     */
    public static function listWithAbilities(iterable $tasks, User $user): AnonymousResourceCollection
    {
        $viewOnly = $user->viewOnlyProjectIds();
        $collection = static::collection($tasks);
        foreach ($collection->collection as $task) {
            $task->editable = ! in_array($task->project_id, $viewOnly, true);
        }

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
            'can' => $this->when($this->abilities || $this->editable !== null, fn () => $this->abilities ? [
                'update' => (bool) $request->user()?->can('update', $this->resource),
                'delete' => (bool) $request->user()?->can('delete', $this->resource),
            ] : [
                'update' => $this->editable,
                'delete' => $this->editable && $this->ownedBy($request->user()),
            ]),
        ];
    }

    /** They added it, own its project or are an admin (see TaskPolicy::delete). */
    private function ownedBy(User $user): bool
    {
        return $user->is_admin || $this->reporter_id === $user->id || $this->project->owner_id === $user->id;
    }
}
