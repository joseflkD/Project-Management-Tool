<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A file attached to a task. The file is on the `attachments` disk at
 * projects/{project}/tasks/{task}/{uuid}.{ext}, so deleting a task or a
 * project can remove its folder in one go (see Task and Project).
 *
 * With a `comment_id` it belongs to that comment instead. Those are uploaded
 * first, as `pending`, and joined to the comment when it's posted.
 */
class TaskAttachment extends Model
{
    public const DISK = 'attachments';

    /** Largest file, in kilobytes. Vercel caps a request at about 4.5 MB. */
    public const MAX_KB = 4096;

    public const MAX_PER_TASK = 20;

    public const MAX_PER_COMMENT = 5;

    /** How long an upload waits for its comment before it's cleared away. */
    public const PENDING_MINUTES = 60;

    /** Allowed file types, checked against the file's content and its name. */
    public const EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv'];

    /** Shown in the browser rather than downloaded: raster images only, never SVG or HTML. */
    public const INLINE_MIMES = ['image/png', 'image/jpeg', 'image/webp', 'image/gif'];

    protected $fillable = ['task_id', 'comment_id', 'pending', 'user_id', 'disk', 'path', 'name', 'mime', 'size'];

    protected function casts(): array
    {
        return ['pending' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::deleted(function (TaskAttachment $attachment) {
            Storage::disk($attachment->disk)->delete($attachment->path);
        });
    }

    public static function folderFor(Task $task): string
    {
        return "projects/{$task->project_id}/tasks/{$task->id}";
    }

    /**
     * Remove uploads on a task whose comment was never posted.
     */
    public static function clearPending(Task $task): void
    {
        static::where('task_id', $task->id)->where('pending', true)
            ->where('created_at', '<', now()->subMinutes(self::PENDING_MINUTES))
            ->get()->each->delete();
    }

    public function isImage(): bool
    {
        return in_array($this->mime, self::INLINE_MIMES, true);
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
