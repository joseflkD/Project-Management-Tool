<?php

namespace App\Models;

use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * Something a teammate did that one person should know about, for the bell in
 * the web app. Added where it happens (see the API controllers), never about
 * your own actions and only to people on the project.
 *
 * Types:
 * - task.assigned: the actor gave you the task
 * - task.commented: on a task assigned to you, or one you've commented on
 * - task.finished: a task you created was moved to Done
 * - project.added: the actor added you to the project
 *
 * They go when their task, comment or project does. Read ones are removed
 * after a while, when that person gets a new one.
 */
class UserNotification extends Model
{
    public const UPDATED_AT = null;

    /** How long read ones are kept. */
    private const KEEP_READ_DAYS = 60;

    protected $fillable = ['user_id', 'actor_id', 'project_id', 'task_id', 'task_comment_id', 'type', 'read_at'];

    /**
     * Tell the task's assignee, unless they took it themselves. Whoever had
     * it before no longer needs to hear that it was theirs.
     */
    public static function taskAssigned(User $actor, Task $task): void
    {
        static::where('task_id', $task->id)->where('type', 'task.assigned')->whereNull('read_at')->delete();
        static::send($actor, $task->project, 'task.assigned', [$task->assignee_id], $task);
    }

    /**
     * Tell the task's creator when it's finished. If it's reopened before
     * they've seen that, take it back.
     */
    public static function taskStatusChanged(User $actor, Task $task): void
    {
        static::where('task_id', $task->id)->where('type', 'task.finished')->whereNull('read_at')->delete();

        if ($task->status === TaskStatus::Done) {
            static::send($actor, $task->project, 'task.finished', [$task->reporter_id], $task);
        }
    }

    /**
     * Tell the task's assignee and everyone who has commented on it.
     */
    public static function taskCommented(User $actor, Task $task, TaskComment $comment): void
    {
        $people = [$task->assignee_id, ...$task->comments()->reorder()->distinct()->pluck('user_id')];

        static::send($actor, $task->project, 'task.commented', $people, $task, $comment);
    }

    public static function addedToProject(User $actor, Project $project, User $member): void
    {
        static::send($actor, $project, 'project.added', [$member->id]);
    }

    /**
     * @param  array<int, int|null>  $userIds
     */
    private static function send(User $actor, Project $project, string $type, array $userIds, ?Task $task = null, ?TaskComment $comment = null): void
    {
        $userIds = array_diff(array_unique(array_filter($userIds)), [$actor->id]);
        if (! $userIds) {
            return;
        }

        $userIds = $project->members()->whereKey($userIds)->pluck('users.id');

        static::whereIn('user_id', $userIds)->where('read_at', '<', now()->subDays(self::KEEP_READ_DAYS))->delete();

        foreach ($userIds as $userId) {
            static::create([
                'user_id' => $userId,
                'actor_id' => $actor->id,
                'project_id' => $project->id,
                'task_id' => $task?->id,
                'task_comment_id' => $comment?->id,
                'type' => $type,
            ]);
        }
    }

    /**
     * The user's own, from projects they're still on.
     */
    public function scopeFor(Builder $query, User $user): void
    {
        $query->where('user_id', $user->id)
            ->whereIn('project_id', DB::table('project_user')->select('project_id')->where('user_id', $user->id));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }
}
