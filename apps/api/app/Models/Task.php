<?php

namespace App\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\TaskType;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'project_id', 'title', 'description', 'type', 'status', 'priority',
    'story_points', 'assignee_id', 'reporter_id', 'due_date', 'position',
])]
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'type' => 'task',
        'status' => 'todo',
        'priority' => 'medium',
        'position' => 0,
    ];

    protected static function booted(): void
    {
        static::creating(function (Task $task) {
            $task->number ??= $task->project->nextTaskNumber();
        });

        // The database removes the attachment rows; this removes the files.
        static::deleted(function (Task $task) {
            Storage::disk(TaskAttachment::DISK)->deleteDirectory(TaskAttachment::folderFor($task));
        });

        // Keep completed_at in step with the status (used for velocity).
        static::saving(function (Task $task) {
            if (! $task->isDirty('status')) {
                return;
            }

            $task->completed_at = $task->status === TaskStatus::Done
                ? ($task->completed_at ?? now())
                : null;
        });
    }

    /**
     * The task's code, e.g. "TL-12".
     *
     * @return Attribute<string, never>
     */
    protected function code(): Attribute
    {
        return Attribute::get(fn () => $this->project?->key.'-'.$this->number);
    }

    /**
     * Tasks in projects the given user is a member of.
     *
     * @param  Builder<Task>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->whereIn('project_id', Project::visibleTo($user)->select('id'));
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
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TaskType::class,
            'status' => TaskStatus::class,
            'priority' => TaskPriority::class,
            'due_date' => 'date',
            'completed_at' => 'datetime',
            'story_points' => 'integer',
        ];
    }

    /**
     * The task's own files. Those on comments come with the comment.
     *
     * @return HasMany<TaskAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(TaskAttachment::class)->whereNull('comment_id')->where('pending', false)->orderBy('id');
    }

    /**
     * @return HasMany<TaskComment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(TaskComment::class)->orderBy('id');
    }

    /**
     * @return BelongsToMany<Label, $this>
     */
    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(Label::class)->orderBy('name');
    }

    /**
     * @return HasMany<ChecklistItem, $this>
     */
    public function checklistItems(): HasMany
    {
        return $this->hasMany(ChecklistItem::class)->orderBy('position')->orderBy('id');
    }

    /**
     * The counts shown on cards in task lists: files, comments, and the
     * checklist's steps and how many are done.
     *
     * @return array<int|string, mixed>
     */
    public static function listCounts(): array
    {
        return [
            'attachments',
            'comments',
            'checklistItems as checklist_total',
            'checklistItems as checklist_done' => fn ($query) => $query->where('done', true),
        ];
    }
}
