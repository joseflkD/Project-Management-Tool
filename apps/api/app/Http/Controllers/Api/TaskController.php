<?php

namespace App\Http\Controllers\Api;

use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tasks\MoveTaskRequest;
use App\Http\Requests\Tasks\StoreTaskRequest;
use App\Http\Requests\Tasks\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Activity;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TaskController extends Controller
{
    /** Most done tasks "My Tasks" lists, newest first. */
    private const DONE_LIMIT = 100;

    /** Most open tasks it lists. */
    private const OPEN_LIMIT = 200;

    /** Most tasks a calendar range lists, and the longest range in days. */
    private const RANGE_LIMIT = 500;

    private const RANGE_DAYS = 62;

    /**
     * Tasks assigned to the user in projects they're a member of.
     * ?status=open (default): not done, soonest due first, undated last.
     * ?status=done: most recently completed first.
     * ?from=&to= (dates, for the calendar): open and done tasks due in that
     * range, up to 62 days, by due date.
     */
    public function mine(Request $request): AnonymousResourceCollection
    {
        $input = $request->validate([
            'status' => ['sometimes', Rule::in(['open', 'done'])],
            'from' => ['required_with:to', 'date_format:Y-m-d'],
            'to' => ['required_with:from', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        if (isset($input['from'])) {
            if (Carbon::parse($input['from'])->diffInDays(Carbon::parse($input['to'])) > self::RANGE_DAYS) {
                throw ValidationException::withMessages(['to' => 'Pick a range of up to '.self::RANGE_DAYS.' days.']);
            }

            return TaskResource::listWithAbilities($this->assignedTo($request)
                ->with(['project', 'assignee', 'labels'])
                ->withCount(Task::listCounts())
                ->whereDate('due_date', '>=', $input['from'])
                ->whereDate('due_date', '<=', $input['to'])
                ->orderBy('due_date')
                ->orderBy('position')
                ->orderBy('id')
                ->limit(self::RANGE_LIMIT)
                ->get(), $request->user());
        }

        $status = $input['status'] ?? 'open';

        $tasks = $this->assignedTo($request)
            ->with(['project', 'assignee', 'labels'])
            ->withCount(Task::listCounts())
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

        return TaskResource::listWithAbilities($tasks, $request->user());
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

        // Nobody was mentioned (null means "unassigned" was chosen): on a
        // project with only you on it, the task is yours
        if (! array_key_exists('assignee_id', $data) && $project->members()->pluck('users.id')->all() === [$request->user()->id]) {
            $data['assignee_id'] = $request->user()->id;
        }

        $task = $project->tasks()->create([
            ...Arr::except($data, 'label_ids'),
            'status' => $status,
            'reporter_id' => $request->user()->id,
            'position' => $this->endOfColumn($project->id, $status),
        ]);

        if (! empty($data['label_ids'])) {
            $task->labels()->sync($data['label_ids']);
        }
        Activity::record($request->user(), $project, 'task.created', $task);
        UserNotification::taskAssigned($request->user(), $task);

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

        $data = $request->validated();
        $task->fill(Arr::except($data, 'label_ids'));
        $changed = array_keys($task->getDirty());
        $fromStatus = $task->getRawOriginal('status');

        // A task moved to another column goes to the bottom of it
        if ($task->isDirty('status')) {
            $task->position = $this->endOfColumn($task->project_id, $task->status);
        }

        $task->save();
        if (array_key_exists('label_ids', $data)) {
            $sync = $task->labels()->sync($data['label_ids']);
            if ($sync['attached'] || $sync['detached']) {
                $changed[] = 'labels';
            }
        }
        $this->recordChanges($request->user(), $task, $changed, $fromStatus);

        return $this->present($task);
    }

    public function destroy(Request $request, Task $task): Response
    {
        Gate::authorize('delete', $task);

        DB::transaction(function () use ($task, $request) {
            Activity::record($request->user(), $task->project, 'task.deleted', $task);
            $task->delete();
        });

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
        $fromStatus = $task->status->value;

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

        // Reordering within a column isn't worth an entry
        if ($fromStatus !== $status->value) {
            $this->recordChanges($request->user(), $task, ['status'], $fromStatus);
        }

        return $this->present($task);
    }

    /**
     * Log an edit: moving columns and assigning get entries of their own,
     * anything else one "updated" entry naming the fields. Those first two
     * can also notify someone.
     *
     * @param  list<string>  $changed  attributes that changed
     */
    private function recordChanges(User $user, Task $task, array $changed, ?string $fromStatus): void
    {
        $project = $task->project;

        if (in_array('status', $changed, true)) {
            Activity::record($user, $project, 'task.status_changed', $task, ['from' => $fromStatus, 'to' => $task->status->value]);
            UserNotification::taskStatusChanged($user, $task);
        }

        if (in_array('assignee_id', $changed, true)) {
            $assignee = $task->load('assignee')->assignee;
            Activity::record($user, $project, 'task.assigned', $task, [
                'assignee' => $assignee ? ['id' => $assignee->id, 'name' => $assignee->name] : null,
            ]);
            UserNotification::taskAssigned($user, $task);
        }

        $fields = array_values(array_diff($changed, ['status', 'assignee_id', 'position']));
        if ($fields) {
            Activity::record($user, $project, 'task.updated', $task, ['fields' => $fields]);
        }
    }

    private function present(Task $task): TaskResource
    {
        $task->load(['project', 'assignee', 'reporter', 'labels', 'checklistItems', 'attachments.user'])->loadCount(Task::listCounts());
        // The delete check on each file asks for its task and project: hand them over
        $task->attachments->each->setRelation('task', $task);

        return (new TaskResource($task))->withAbilities();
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
