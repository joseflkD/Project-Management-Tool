<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TaskAttachmentResource;
use App\Models\Activity;
use App\Models\Task;
use App\Models\TaskAttachment;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Files on a task: add one, remove one, and fetch one through a signed link.
 * With `for_comment`, the file waits for a comment to be posted with it
 * (TaskCommentController).
 */
class TaskAttachmentController extends Controller
{
    public function store(Request $request, Task $task): TaskAttachmentResource
    {
        Gate::authorize('update', $task);

        $request->validate([
            'file' => [
                'required', 'file', 'max:'.TaskAttachment::MAX_KB,
                // Both the content and the name must be an allowed type
                'mimes:'.implode(',', TaskAttachment::EXTENSIONS),
                'extensions:'.implode(',', TaskAttachment::EXTENSIONS),
            ],
        ], [
            'file.max' => 'Files can be up to '.(TaskAttachment::MAX_KB / 1024).' MB.',
            'file.mimes' => 'That type of file isn\'t supported. Use images, PDFs, Office documents, text or CSV files.',
            'file.extensions' => 'That type of file isn\'t supported. Use images, PDFs, Office documents, text or CSV files.',
        ]);

        $forComment = $request->boolean('for_comment');
        if ($forComment) {
            TaskAttachment::clearPending($task);
        } elseif ($task->attachments()->count() >= TaskAttachment::MAX_PER_TASK) {
            throw ValidationException::withMessages(['file' => 'A task can have up to '.TaskAttachment::MAX_PER_TASK.' files.']);
        }

        $file = $request->file('file');
        $extension = $file->guessExtension() ?: strtolower($file->getClientOriginalExtension());
        $path = $file->storeAs(TaskAttachment::folderFor($task), Str::uuid().'.'.$extension, TaskAttachment::DISK);

        $attachment = DB::transaction(function () use ($request, $task, $file, $path, $forComment) {
            $attachment = $task->attachments()->create([
                'user_id' => $request->user()->id,
                'pending' => $forComment,
                'disk' => TaskAttachment::DISK,
                'path' => $path,
                'name' => $this->cleanName($file->getClientOriginalName()),
                'mime' => $file->getMimeType() ?: 'application/octet-stream',
                'size' => $file->getSize(),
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

    /**
     * The file itself. Reached through a signed link (see
     * TaskAttachmentResource), so it needs no token. Images open in the
     * browser; everything else downloads.
     */
    public function show(Request $request, TaskAttachment $attachment): StreamedResponse
    {
        $inline = $attachment->isImage() && ! $request->boolean('download');

        return Storage::disk($attachment->disk)->response($attachment->path, $attachment->name, [
            'Content-Type' => $attachment->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cache-Control' => 'private, max-age=3600',
        ], $inline ? 'inline' : 'attachment');
    }

    /**
     * The name as uploaded, without folders or control characters.
     */
    private function cleanName(string $name): string
    {
        $name = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', basename(str_replace('\\', '/', $name))) ?? '');

        return Str::limit($name !== '' ? $name : 'file', 180, '');
    }
}
