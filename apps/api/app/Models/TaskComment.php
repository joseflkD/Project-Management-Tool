<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A comment on a task. Plain text, empty when it's only files. `edited_at` is set when its author
 * changes the text. When the author deletes their account the comment
 * stays, without a name.
 */
class TaskComment extends Model
{
    public const MAX_LENGTH = 5000;

    protected $fillable = ['task_id', 'user_id', 'body', 'edited_at'];

    protected function casts(): array
    {
        return ['edited_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        // One by one, so their files go too
        static::deleting(fn (TaskComment $comment) => $comment->attachments()->get()->each->delete());
    }

    /**
     * @return HasMany<TaskAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(TaskAttachment::class, 'comment_id')->orderBy('id');
    }

    /**
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
