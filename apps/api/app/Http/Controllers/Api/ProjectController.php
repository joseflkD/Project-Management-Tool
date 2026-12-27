<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\StoreProjectRequest;
use App\Http\Requests\Projects\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Http\Resources\TaskResource;
use App\Models\Activity;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Projects the signed-in user is a member of.
 */
class ProjectController extends Controller
{
    /**
     * Active projects first, then on hold, completed and archived;
     * most recently changed first within each.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $projects = Project::visibleTo($request->user())
            ->with(['owner', 'members'])
            ->withTaskCounts()
            ->orderByRaw("case status when 'active' then 0 when 'on_hold' then 1 when 'completed' then 2 else 3 end")
            ->latest('updated_at')
            ->get();

        return ProjectResource::collection($projects);
    }

    public function store(StoreProjectRequest $request): ProjectResource
    {
        Gate::authorize('create', Project::class);

        $data = $request->validated();
        $data['key'] ??= Project::suggestKey($data['name']);

        $project = Project::create([...$data, 'owner_id' => $request->user()->id]);
        Activity::record($request->user(), $project, 'project.created');

        return $this->present($project);
    }

    public function show(Project $project): ProjectResource
    {
        Gate::authorize('view', $project);

        return $this->present($project);
    }

    public function update(UpdateProjectRequest $request, Project $project): ProjectResource
    {
        Gate::authorize('update', $project);

        $project->fill($request->validated());
        $changed = array_keys($project->getDirty());
        $fromStatus = $project->getRawOriginal('status');
        $project->save();

        if ($changed) {
            Activity::record($request->user(), $project, 'project.updated', properties: [
                'fields' => $changed,
                ...in_array('status', $changed, true) ? ['status' => ['from' => $fromStatus, 'to' => $project->status->value]] : [],
            ]);
        }

        return $this->present($project);
    }

    public function destroy(Project $project): Response
    {
        Gate::authorize('delete', $project);

        $project->delete();

        return response()->noContent();
    }

    /**
     * The project's tasks in board order (status column, then position).
     */
    public function tasks(Request $request, Project $project): AnonymousResourceCollection
    {
        Gate::authorize('view', $project);

        $tasks = $project->tasks()
            ->with(['project', 'assignee', 'labels'])
            ->withCount(Task::listCounts())
            ->orderByRaw("case status when 'todo' then 0 when 'in_progress' then 1 when 'review' then 2 else 3 end")
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        return TaskResource::listWithAbilities($tasks, $request->user());
    }

    private function present(Project $project): ProjectResource
    {
        return new ProjectResource($project->loadForDisplay(request()->user()));
    }
}
