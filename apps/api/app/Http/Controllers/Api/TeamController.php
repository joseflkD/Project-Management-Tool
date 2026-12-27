<?php

namespace App\Http\Controllers\Api;

use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\TaskResource;
use App\Http\Resources\TeamMemberResource;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;

/**
 * The people the user shares projects with. Everything here is limited to
 * those shared projects: nobody sees work from projects they're not on.
 */
class TeamController extends Controller
{
    /** "Done recently" looks back this many days. */
    public const RECENT_DAYS = 14;

    public function index(Request $request): AnonymousResourceCollection
    {
        $projectIds = $this->myProjectIds($request->user());

        $people = User::query()
            ->whereHas('projects', fn (Builder $q) => $q->whereIn('projects.id', $projectIds))
            ->with(['projects' => fn (Relation $q) => $q
                ->whereIn('projects.id', $projectIds)
                ->orderBy('projects.name')])
            ->withCount([
                'assignedTasks as open_tasks_count' => fn (Builder $q) => $this->open($q, $projectIds),
                'assignedTasks as overdue_tasks_count' => fn (Builder $q) => $this->open($q, $projectIds)
                    ->whereDate('due_date', '<', today()),
                'assignedTasks as done_recently_count' => fn (Builder $q) => $q
                    ->whereIn('project_id', $projectIds)
                    ->where('status', TaskStatus::Done)
                    ->where('completed_at', '>=', now()->subDays(self::RECENT_DAYS)),
            ])
            ->orderBy('name')
            ->get();

        return TeamMemberResource::collection($people);
    }

    /**
     * A teammate's open tasks in the projects you share, soonest due first.
     */
    public function tasks(Request $request, User $user): AnonymousResourceCollection
    {
        $projectIds = $this->myProjectIds($request->user());

        // Same answer for "no such user" and "not a teammate"
        abort_unless($user->projects()->whereIn('projects.id', $projectIds)->exists(), 404);

        $tasks = $this->open(Task::query(), $projectIds)
            ->where('assignee_id', $user->id)
            ->with(['project', 'assignee'])
            ->orderByRaw('due_date is null')
            ->orderBy('due_date')
            ->orderBy('id')
            ->limit(200)
            ->get();

        return TaskResource::listWithAbilities($tasks, $request->user());
    }

    /**
     * @return Collection<int, int>
     */
    private function myProjectIds(User $user): Collection
    {
        return Project::visibleTo($user)->pluck('id');
    }

    /**
     * @param  Builder<Task>  $query
     * @param  Collection<int, int>  $projectIds
     * @return Builder<Task>
     */
    private function open(Builder $query, Collection $projectIds): Builder
    {
        return $query->whereIn('project_id', $projectIds)->where('status', '!=', TaskStatus::Done);
    }
}
