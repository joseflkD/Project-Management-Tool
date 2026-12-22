<?php

namespace App\Http\Controllers\Api;

use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Search for the header: tasks and projects the user can see, matched by
 * task code (TL-12), task title, or project name or key. Case-insensitive.
 */
class SearchController extends Controller
{
    private const TASK_LIMIT = 8;

    private const PROJECT_LIMIT = 5;

    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => ['required', 'string', 'max:100']]);
        $q = trim($data['q']);
        $user = $request->user();

        if ($q === '') {
            return response()->json(['tasks' => [], 'projects' => []]);
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($q)).'%';
        $contains = fn (Builder $query, string $column) => $query->orWhereRaw("lower($column) like ? escape '\\'", [$like]);

        // "TL-12" (or "tl 12"): that task exactly
        $code = preg_match('/^([A-Za-z][A-Za-z0-9]*)[\s-]+(\d+)$/', $q, $m) ? [strtoupper($m[1]), (int) $m[2]] : null;

        $tasks = Task::visibleTo($user)
            ->with('project:id,name,key,color')
            ->where(function (Builder $query) use ($contains, $code) {
                $contains($query, 'title');
                if ($code) {
                    $query->orWhere(fn (Builder $q) => $q->where('number', $code[1])
                        ->whereHas('project', fn (Builder $p) => $p->whereRaw('upper(key) = ?', [$code[0]])));
                }
            })
            // Exact code first, then open tasks, then the most recently changed
            ->when($code, fn (Builder $query) => $query->orderByRaw(
                'case when number = ? and project_id in (select id from projects where upper(key) = ?) then 0 else 1 end',
                [$code[1], $code[0]],
            ))
            ->orderByRaw('case when status = ? then 1 else 0 end', [TaskStatus::Done->value])
            ->latest('updated_at')
            ->limit(self::TASK_LIMIT)
            ->get()
            ->map(fn (Task $task) => [
                'id' => $task->id,
                'code' => $task->code,
                'title' => $task->title,
                'status' => $task->status->value,
                'status_label' => $task->status->getLabel(),
                'project' => ['id' => $task->project->id, 'name' => $task->project->name, 'color' => $task->project->color],
            ]);

        $projects = Project::visibleTo($user)
            ->where(fn (Builder $query) => $contains($contains($query, 'name'), 'key'))
            ->orderBy('name')
            ->limit(self::PROJECT_LIMIT)
            ->get(['id', 'name', 'key', 'color'])
            ->map(fn (Project $project) => $project->only(['id', 'name', 'key', 'color']));

        return response()->json(['tasks' => $tasks, 'projects' => $projects]);
    }
}
