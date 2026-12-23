<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TaskCommentResource;
use App\Models\Activity;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\UserNotification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Comments on a task, oldest first.
 */
class TaskCommentController extends Controller
{
    public function index(Task $task): AnonymousResourceCollection
    {
        Gate::authorize('view', $task);

        $comments = $task->comments()->with('user')->get();
        // The ability checks ask for the comment's task and project: hand them over
        $comments->each->setRelation('task', $task);

        return TaskCommentResource::collection($comments);
    }

    public function store(Request $request, Task $task): TaskCommentResource
    {
        Gate::authorize('update', $task);

        $body = $this->validBody($request);

        $comment = DB::transaction(function () use ($request, $task, $body) {
            $comment = $task->comments()->create(['user_id' => $request->user()->id, 'body' => $body]);
            Activity::record($request->user(), $task->project, 'task.commented', $task);
            UserNotification::taskCommented($request->user(), $task, $comment);

            return $comment;
        });

        return new TaskCommentResource($comment->setRelation('task', $task)->load('user'));
    }

    public function update(Request $request, TaskComment $comment): TaskCommentResource
    {
        Gate::authorize('update', $comment);

        $body = $this->validBody($request);
        if ($body !== $comment->body) {
            $comment->update(['body' => $body, 'edited_at' => now()]);
        }

        return new TaskCommentResource($comment->load('user'));
    }

    public function destroy(TaskComment $comment): Response
    {
        Gate::authorize('delete', $comment);

        $comment->delete();

        return response()->noContent();
    }

    private function validBody(Request $request): string
    {
        $request->merge(['body' => trim((string) $request->input('body'))]);

        return $request->validate([
            'body' => ['required', 'string', 'max:'.TaskComment::MAX_LENGTH],
        ], [
            'body.required' => 'Write something first.',
            'body.max' => 'Comments can be up to '.number_format(TaskComment::MAX_LENGTH).' characters.',
        ])['body'];
    }
}
