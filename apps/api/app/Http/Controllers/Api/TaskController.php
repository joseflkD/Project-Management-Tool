<?php

namespace App\Http\Controllers\Api;

use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tasks\MoveTaskRequest;
use App\Http\Requests\Tasks\StoreTaskRequest;
use App\Http\Requests\Tasks\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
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

    /**
     * Add a task to a project, at the bottom of its column.
     */
    public function store(StoreTaskRequest $request, Project $project): JsonResponse
    {
        Gate::authorize('create', [Task::class, $project]);

        $data = $request->validated();
        $status = TaskStatus::tryFrom($data['status'] ?? '') ?? TaskStatus::Todo;

        $task = $project->tasks()->create([
            ...$data,
            'status' => $status,
            'reporter_id' => $request->user()->id,
            'position' => $this->endOfColumn($project->id, $status),
        ]);

        return $this->present($task)->response()->setStatusCode(201);
    }

    public function show(Task $task): TaskResource
    {
        Gate::authorize('view', $task);

        return $this->present($task);
    }

    public function update(UpdateTaskRequest $request, Task $task): TaskResource
    {
        Gate::authorize('update', $task);

        $task->fill($request->validated());

        // A task moved to another column goes to the bottom of it
        if ($task->isDirty('status')) {
            $task->position = $this->endOfColumn($task->project_id, $task->status);
        }

        $task->save();

        return $this->present($task);
    }

    public function destroy(Task $task): Response
    {
        Gate::authorize('delete', $task);

        $task->delete();

        return response()->noContent();
    }

    /**
     * Drag and drop on the board: put the task in a column (status) at a
     * position, and renumber that column.
     */
    public function move(MoveTaskRequest $request, Task $task): TaskResource
    {
        Gate::authorize('update', $task);

        $status = TaskStatus::from($request->validated('status'));

        DB::transaction(function () use ($task, $status, $request) {
            $ids = Task::where('project_id', $task->project_id)
                ->where('status', $status)
                ->whereKeyNot($task->id)
                ->orderBy('position')
                ->orderBy('id')
                ->lockForUpdate()
                ->pluck('id')
                ->all();

            $index = min((int) $request->validated('position'), count($ids));
            array_splice($ids, $index, 0, [$task->id]);

            $task->fill(['status' => $status, 'position' => $index])->save();

            // Renumber the column 0, 1, 2… in one query. IDs and positions
            // are integers from the database, formatted with %d.
            $cases = collect($ids)->map(fn (int $id, int $position) => sprintf('when %d then %d', $id, $position))->implode(' ');
            Task::whereKey($ids)->update(['position' => DB::raw("case id {$cases} end")]);
        });

        return $this->present($task);
    }

    private function present(Task $task): TaskResource
    {
        return (new TaskResource($task->load(['project', 'assignee', 'reporter'])))->withAbilities();
    }

    /**
     * The position after the last task in a project's column.
     */
    private function endOfColumn(int $projectId, TaskStatus $status): int
    {
        return (int) Task::where('project_id', $projectId)->where('status', $status)->max('position') + 1;
    }

    /**
     * @return Builder<Task>
     */
    private function assignedTo(Request $request): Builder
    {
        return Task::visibleTo($request->user())->where('assignee_id', $request->user()->id);
    }
}
