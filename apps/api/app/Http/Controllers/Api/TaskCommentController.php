<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TaskCommentResource;
use App\Models\Activity;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskComment;
use App\Models\UserNotification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Comments on a task, oldest first. Each can have files: they're uploaded
 * first (TaskAttachmentController), then named in `attachment_ids`.
 */
class TaskCommentController extends Controller
{
    public function index(Task $task): AnonymousResourceCollection
    {
        Gate::authorize('view', $task);

        $comments = $task->comments()->with(['user', 'attachments'])->get();
        // The ability checks ask for the comment's task and project: hand them over
        $comments->each->setRelation('task', $task);

        return TaskCommentResource::collection($comments);
    }

    public function store(Request $request, Task $task): TaskCommentResource
    {
        Gate::authorize('update', $task);

        $files = $this->validFiles($request);
        $body = $this->validBody($request, filesOnly: (bool) $files);

        $comment = DB::transaction(function () use ($request, $task, $body, $files) {
            $comment = $task->comments()->create(['user_id' => $request->user()->id, 'body' => $body]);
            if ($files) {
                $joined = TaskAttachment::whereKey($files)
                    ->where(['task_id' => $task->id, 'user_id' => $request->user()->id, 'pending' => true])
                    ->update(['comment_id' => $comment->id, 'pending' => false]);
                if ($joined !== count($files)) {
                    throw ValidationException::withMessages(['attachment_ids' => 'Some of the files are missing. Please add them again.']);
                }
            }
            Activity::record($request->user(), $task->project, 'task.commented', $task);
            UserNotification::taskCommented($request->user(), $task, $comment);

            return $comment;
        });

        TaskAttachment::clearPending($task);

        return new TaskCommentResource($comment->setRelation('task', $task)->load(['user', 'attachments']));
    }

    public function update(Request $request, TaskComment $comment): TaskCommentResource
    {
        Gate::authorize('update', $comment);

        // With `attachment_ids`, the files to keep; the rest are removed
        $removed = $request->has('attachment_ids')
            ? $comment->attachments->whereNotIn('id', $this->validFiles($request))
            : collect();
        $body = $this->validBody($request, filesOnly: $comment->attachments->count() > $removed->count());

        if ($body !== $comment->body || $removed->isNotEmpty()) {
            DB::transaction(function () use ($comment, $body, $removed) {
                $comment->update(['body' => $body, 'edited_at' => now()]);
                $removed->each->delete();
            });
        }

        return new TaskCommentResource($comment->load(['user', 'attachments']));
    }

    public function destroy(TaskComment $comment): Response
    {
        Gate::authorize('delete', $comment);

        DB::transaction(fn () => $comment->delete());

        return response()->noContent();
    }

    /**
     * @return array<int, int>
     */
    private function validFiles(Request $request): array
    {
        $ids = $request->validate([
            'attachment_ids' => ['nullable', 'array', 'max:'.TaskAttachment::MAX_PER_COMMENT],
            'attachment_ids.*' => ['integer', 'distinct'],
        ], [
            'attachment_ids.max' => 'A comment can have up to '.TaskAttachment::MAX_PER_COMMENT.' files.',
        ])['attachment_ids'] ?? [];

        return array_map('intval', $ids);
    }

    /**
     * The text, which may be left out when there are files.
     */
    private function validBody(Request $request, bool $filesOnly = false): string
    {
        $request->merge(['body' => trim((string) $request->input('body'))]);

        return $request->validate([
            'body' => [$filesOnly ? 'present' : 'required', 'string', 'max:'.TaskComment::MAX_LENGTH],
        ], [
            'body.required' => 'Write something first.',
            'body.max' => 'Comments can be up to '.number_format(TaskComment::MAX_LENGTH).' characters.',
        ])['body'];
    }
}
