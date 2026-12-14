<?php

namespace App\Http\Controllers\Api;

use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\TaskType;
use App\Http\Controllers\Controller;
use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Data for the web dashboard, limited to projects the user is a member of.
 */
class DashboardController extends Controller
{
    /** Length of the window used for velocity, in days. */
    private const VELOCITY_WINDOW_DAYS = 14;

    public function stats(Request $request): JsonResponse
    {
        $user = $request->user();
        $tasks = fn (): Builder => $this->visibleTasks($user);

        $counts = $tasks()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($n) => (int) $n);

        $total = max($counts->sum(), 1);
        $count = fn (TaskStatus $status): int => $counts->get($status->value, 0);
        $pct = fn (TaskStatus $status): int => (int) round($count($status) / $total * 100);

        $openBugs = $tasks()->where('type', TaskType::Bug)->where('status', '!=', TaskStatus::Done);

        $velocity = $this->completedPoints($tasks(), self::VELOCITY_WINDOW_DAYS, 0);
        $previous = $this->completedPoints($tasks(), self::VELOCITY_WINDOW_DAYS * 2, self::VELOCITY_WINDOW_DAYS);

        return response()->json([
            'active_projects' => Project::visibleTo($user)->where('status', ProjectStatus::Active)->count(),
            'open_bugs' => (clone $openBugs)->count(),
            'critical_bugs' => (clone $openBugs)->where('priority', TaskPriority::Urgent)->count(),
            'velocity' => $velocity,
            'velocity_change' => $previous > 0 ? (int) round(($velocity - $previous) / $previous * 100) : null,
            'todo' => $count(TaskStatus::Todo),
            'in_progress' => $count(TaskStatus::InProgress),
            'review' => $count(TaskStatus::Review),
            'done' => $count(TaskStatus::Done),
            'todo_pct' => $pct(TaskStatus::Todo),
            'prog_pct' => $pct(TaskStatus::InProgress),
            'rev_pct' => $pct(TaskStatus::Review),
            'done_pct' => $pct(TaskStatus::Done),
            'deadlines' => $this->upcomingDeadlines($user),
        ]);
    }

    public function activity(): JsonResponse
    {
        // There's no activity log yet; the web app shows this as a single feed item.
        return response()->json([
            ['avatar' => null, 'name' => null, 'action' => 'No activity yet.', 'time' => 'now', 'icon' => 'info'],
        ]);
    }

    /**
     * Open tasks assigned to the user, in board order.
     */
    public function myTasks(Request $request): AnonymousResourceCollection
    {
        $tasks = $this->visibleTasks($request->user())
            ->where('assignee_id', $request->user()->id)
            ->where('status', '!=', TaskStatus::Done)
            ->with(['project', 'assignee'])
            ->orderBy('position')
            ->orderBy('id')
            ->limit(50)
            ->get();

        return TaskResource::collection($tasks);
    }

    /**
     * @return Builder<Task>
     */
    private function visibleTasks(User $user): Builder
    {
        return Task::query()->whereIn('project_id', Project::visibleTo($user)->select('id'));
    }

    /**
     * Story points of tasks completed between $fromDaysAgo and $toDaysAgo.
     *
     * @param  Builder<Task>  $tasks
     */
    private function completedPoints(Builder $tasks, int $fromDaysAgo, int $toDaysAgo): int
    {
        return (int) $tasks
            ->where('status', TaskStatus::Done)
            ->where('completed_at', '>=', now()->subDays($fromDaysAgo))
            ->when($toDaysAgo > 0, fn (Builder $q) => $q->where('completed_at', '<', now()->subDays($toDaysAgo)))
            ->sum('story_points');
    }

    /**
     * The next three open tasks with a due date.
     *
     * @return list<array{title: string, date: string, priority: string, color: string}>
     */
    private function upcomingDeadlines(User $user): array
    {
        return $this->visibleTasks($user)
            ->where('status', '!=', TaskStatus::Done)
            ->whereDate('due_date', '>=', today())
            ->orderBy('due_date')
            ->limit(3)
            ->get()
            ->map(function (Task $task) {
                [$priority, $color] = $task->priority->badge();

                return [
                    'title' => $task->title,
                    'date' => $task->due_date->format('M j, Y'),
                    'priority' => $priority,
                    'color' => $color,
                ];
            })
            ->all();
    }
}
