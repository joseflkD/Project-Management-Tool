<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\HandlesFiles;
use App\Http\Controllers\Controller;
use App\Http\Resources\TaskAttachmentResource;
use App\Models\Activity;
use App\Models\Task;
use App\Models\TaskAttachment;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Files on a task: add one, remove one, and fetch one through a signed link.
 * With `for_comment`, the file waits for a comment to be posted with it
 * (TaskCommentController).
 */
class TaskAttachmentController extends Controller
{
    use HandlesFiles;

    public function store(Request $request, Task $task): TaskAttachmentResource
    {
        Gate::authorize('update', $task);

        $file = $this->validFile($request);

        $forComment = $request->boolean('for_comment');
        if ($forComment) {
            TaskAttachment::clearPending($task);
        } elseif ($task->attachments()->count() >= TaskAttachment::MAX_PER_TASK) {
            throw ValidationException::withMessages(['file' => 'A task can have up to '.TaskAttachment::MAX_PER_TASK.' files.']);
        }

        $stored = $this->storeFile($file, TaskAttachment::folderFor($task));

        $attachment = DB::transaction(function () use ($request, $task, $stored, $forComment) {
            $attachment = $task->attachments()->create([
                'user_id' => $request->user()->id,
                'pending' => $forComment,
                ...$stored,
            ]);
            if (! $forComment) {
                Activity::record($request->user(), $task->project, 'task.attachment_added', $task, ['file' => $attachment->name]);
            }

            return $attachment;
        });

        return new TaskAttachmentResource($attachment->load('user'));
    }

    public function destroy(Request $request, TaskAttachment $attachment): Response
    {
        Gate::authorize('delete', $attachment);

        $task = $attachment->task;
        DB::transaction(function () use ($request, $attachment, $task) {
            if (! $attachment->pending) {
                Activity::record($request->user(), $task->project, 'task.attachment_removed', $task, ['file' => $attachment->name]);
            }
            $attachment->delete();
        });

        return response()->noContent();
    }

    /** Reached through a signed link (see TaskAttachmentResource). */
    public function show(Request $request, TaskAttachment $attachment): StreamedResponse
    {
        return $this->sendFile($request, $attachment);
    }
}
