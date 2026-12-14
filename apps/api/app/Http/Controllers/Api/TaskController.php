<?php

namespace App\Http\Controllers\Api;

use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tasks\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    /** Most done tasks "My Tasks" lists, newest first. */
    private const DONE_LIMIT = 100;

    /** Most open tasks it lists. */
    private const OPEN_LIMIT = 200;

    /**
     * Tasks assigned to the user in projects they're a member of.
     * ?status=open (default): not done, soonest due first, undated last.
     * ?status=done: most recently completed first.
     */
    public function mine(Request $request): AnonymousResourceCollection
    {
        $status = $request->validate([
            'status' => ['sometimes', Rule::in(['open', 'done'])],
        ])['status'] ?? 'open';

        $tasks = $this->assignedTo($request)
            ->with(['project', 'assignee'])
            ->when($status === 'open', fn (Builder $q) => $q
                ->where('status', '!=', TaskStatus::Done)
                ->orderByRaw('due_date is null')
                ->orderBy('due_date')
                ->orderBy('position')
                ->orderBy('id')
                ->limit(self::OPEN_LIMIT))
            ->when($status === 'done', fn (Builder $q) => $q
                ->where('status', TaskStatus::Done)
                ->latest('completed_at')
                ->latest('id')
                ->limit(self::DONE_LIMIT))
            ->get();

        return TaskResource::collection($tasks);
    }

    /**
     * How many of the user's tasks are open, overdue and done.
     */
    public function myCounts(Request $request): JsonResponse
    {
        $open = fn () => $this->assignedTo($request)->where('status', '!=', TaskStatus::Done);

        return response()->json([
            'open' => $open()->count(),
            'overdue' => $open()->whereDate('due_date', '<', today())->count(),
            'done' => $this->assignedTo($request)->where('status', TaskStatus::Done)->count(),
        ]);
    }

    public function update(UpdateTaskRequest $request, Task $task): TaskResource
    {
        Gate::authorize('update', $task);

        $task->update($request->validated());

        return new TaskResource($task->load(['project', 'assignee']));
    }

    /**
     * @return Builder<Task>
     */
    private function assignedTo(Request $request): Builder
    {
        return Task::visibleTo($request->user())->where('assignee_id', $request->user()->id);
    }
}
