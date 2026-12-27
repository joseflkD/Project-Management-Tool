<?php

namespace App\Http\Controllers\Api;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The Home page: the user's projects under way and everyone's open tasks in
 * them. The web app lays them out by due date, in the viewer's own time zone.
 */
class TimelineController extends Controller
{
    /** Most tasks sent, soonest due first and undated last. */
    private const TASK_LIMIT = 500;

    public function __invoke(Request $request): JsonResponse
    {
        $open = fn (Builder $q) => $q->where('status', '!=', TaskStatus::Done);

        $projects = Project::visibleTo($request->user())
            ->whereIn('status', [ProjectStatus::Active, ProjectStatus::OnHold])
            ->withCount(['tasks as open_count' => $open])
            ->orderByRaw('case when status = ? then 0 else 1 end', [ProjectStatus::Active->value])
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        $tasks = $open(Task::query())
            ->whereIn('project_id', $projects->pluck('id'))
            ->with(['project', 'assignee', 'labels'])
            ->withCount(Task::listCounts())
            ->orderByRaw('due_date is null')
            ->orderBy('due_date')
            ->orderBy('position')
            ->orderBy('id')
            ->limit(self::TASK_LIMIT)
            ->get();

        $viewOnly = $request->user()->viewOnlyProjectIds();

        return response()->json([
            'projects' => $projects->map(fn (Project $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'key' => $p->key,
                'color' => $p->color,
                'status' => $p->status->value,
                'open' => (int) $p->open_count,
                'can' => ['contribute' => ! in_array($p->id, $viewOnly, true)],
            ])->values(),
            'tasks' => TaskResource::listWithAbilities($tasks, $request->user()),
        ]);
    }
}
