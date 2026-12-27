<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * One entry in a project's activity log, such as "Sam moved POS-12 to Done".
 * Entries are added where the change happens (see the API controllers), so
 * each one knows who made it. Seeders and the admin panel don't add any.
 *
 * Types and their properties:
 * - project.created
 * - project.updated: fields (names of what changed), status {from, to} when it changed
 * - task.created, task.deleted
 * - task.status_changed: from, to (TaskStatus values)
 * - task.assigned: assignee {id, name}, or null when unassigned
 * - task.updated: fields (labels too, when they changed)
 * - task.attachment_added, task.attachment_removed: file (its name)
 * - task.checklist_completed: steps (how many), when the last open step is ticked
 * - task.commented (the text isn't kept here, so deleting a comment removes it)
 * - member.added, member.removed: member {id, name}
 * - member.role_changed: member {id, name}, role (member or viewer)
 * - member.joined (accepted an invitation), member.left
 *
 * Task entries also keep task {code, title} as they were, so they still
 * read well after the task is renamed or deleted.
 *
 * @property array<string, mixed>|null $properties
 */
class Activity extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['project_id', 'user_id', 'task_id', 'type', 'properties'];

    /**
     * @param  array<string, mixed>  $properties
     */
    public static function record(?User $user, Project $project, string $type, ?Task $task = null, array $properties = []): self
    {
        if ($task) {
            $properties = ['task' => ['code' => $task->code, 'title' => $task->title], ...$properties];
        }

        return static::create([
            'project_id' => $project->id,
            'user_id' => $user?->id,
            'task_id' => $task?->exists ? $task->id : null,
            'type' => $type,
            'properties' => $properties ?: null,
        ]);
    }

    /**
     * Entries from projects the user is a member of.
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->whereIn('project_id', DB::table('project_user')->select('project_id')->where('user_id', $user->id));
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'properties' => 'array',
        ];
    }
}
