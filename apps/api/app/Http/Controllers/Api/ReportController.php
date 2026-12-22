<?php

namespace App\Http\Controllers\Api;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * Numbers for the Reports page, over the projects the user is on (or one
 * of them) and a period ending today.
 */
class ReportController extends Controller
{
    /** Period length in days => the size of one chart bucket in days. */
    public const PERIODS = [7 => 1, 30 => 1, 84 => 7];

    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'days' => ['nullable', 'integer', Rule::in(array_keys(self::PERIODS))],
            'project' => ['nullable', 'integer'],
        ]);

        $projects = Project::visibleTo($request->user())->orderBy('name')->get(['id', 'name', 'key']);
        $projectId = isset($data['project']) ? (int) $data['project'] : null;
        // Same answer for "no such project" and "not yours"
        abort_if($projectId !== null && ! $projects->contains('id', $projectId), 404);
        $ids = $projectId !== null ? collect([$projectId]) : $projects->pluck('id');

        $days = (int) ($data['days'] ?? 30);
        $start = today()->subDays($days - 1); // the period includes today
        $prevStart = $start->copy()->subDays($days);

        $tasks = fn (): Builder => Task::query()->whereIn('project_id', $ids);
        $open = fn (): Builder => $tasks()->where('status', '!=', TaskStatus::Done);

        $completed = $tasks()
            ->where('status', TaskStatus::Done)
            ->where('completed_at', '>=', $prevStart)
            ->get(['id', 'assignee_id', 'created_at', 'completed_at']);
        $created = $tasks()->where('created_at', '>=', $prevStart)->pluck('created_at');

        $inPeriod = fn (Carbon $at): bool => $at->gte($start);
        $completedNow = $completed->filter(fn (Task $t) => $inPeriod($t->completed_at));

        return response()->json([
            'days' => $days,
            'from' => $start->toDateString(),
            'to' => today()->toDateString(),
            'projects' => $projects->map->only(['id', 'name', 'key'])->values(),
            'project_id' => $projectId,

            'summary' => [
                'completed' => $completedNow->count(),
                'completed_prev' => $completed->count() - $completedNow->count(),
                'created' => $created->filter($inPeriod)->count(),
                'created_prev' => $created->reject($inPeriod)->count(),
                'open' => $open()->count(),
                'overdue' => $open()->whereDate('due_date', '<', today())->count(),
                'unassigned' => $open()->whereNull('assignee_id')->count(),
                ...$this->cycleTime($completedNow),
            ],

            'flow' => $this->flow($start, $days, $created, $completed->pluck('completed_at')),

            'open_by_status' => $this->countBy($open(), 'status', collect(TaskStatus::cases())
                ->reject(fn (TaskStatus $s) => $s === TaskStatus::Done)
                ->mapWithKeys(fn (TaskStatus $s) => [$s->value => $s->getLabel()])),
            'open_by_priority' => $this->countBy($open(), 'priority', collect(TaskPriority::cases())
                ->mapWithKeys(fn (TaskPriority $p) => [$p->value => $p->getLabel()])),

            'people' => $this->people($ids, $open, $completedNow),
            'by_project' => $this->byProject($ids, $start),
        ]);
    }

    /**
     * How long finished tasks took, from creation to done, in days.
     *
     * @param  Collection<int, Task>  $tasks
     * @return array{cycle_days_median: ?float, cycle_sample: int}
     */
    private function cycleTime(Collection $tasks): array
    {
        $durations = $tasks
            ->filter(fn (Task $t) => $t->created_at && $t->completed_at->gte($t->created_at))
            ->map(fn (Task $t) => $t->created_at->diffInMinutes($t->completed_at) / 1440)
            ->sort()
            ->values();

        $n = $durations->count();
        $median = match (true) {
            $n === 0 => null,
            $n % 2 === 1 => $durations[intdiv($n, 2)],
            default => ($durations[$n / 2 - 1] + $durations[$n / 2]) / 2,
        };

        return ['cycle_days_median' => $median === null ? null : round($median, 1), 'cycle_sample' => $n];
    }

    /**
     * Tasks created and completed per day (or per week for long periods).
     *
     * @param  Collection<int, Carbon>  $created
     * @param  Collection<int, Carbon>  $completed
     * @return list<array{from: string, to: string, created: int, completed: int}>
     */
    private function flow(Carbon $start, int $days, Collection $created, Collection $completed): array
    {
        $size = self::PERIODS[$days];
        $buckets = [];
        $bucketOf = []; // 'Y-m-d' => bucket index

        for ($i = 0; $i < $days / $size; $i++) {
            $from = $start->copy()->addDays($i * $size);
            $buckets[] = ['from' => $from->toDateString(), 'to' => $from->copy()->addDays($size - 1)->toDateString(), 'created' => 0, 'completed' => 0];
            for ($d = 0; $d < $size; $d++) {
                $bucketOf[$from->copy()->addDays($d)->toDateString()] = $i;
            }
        }

        foreach (['created' => $created, 'completed' => $completed] as $key => $dates) {
            foreach ($dates as $at) {
                $i = $bucketOf[$at->toDateString()] ?? null;
                if ($i !== null) {
                    $buckets[$i][$key]++;
                }
            }
        }

        return $buckets;
    }

    /**
     * Counts for every value of a column, in the given order, zeros included.
     *
     * @param  Collection<string, string>  $labels  value => label
     * @return list<array{key: string, label: string, count: int}>
     */
    private function countBy(Builder $query, string $column, Collection $labels): array
    {
        $counts = $query->toBase()->selectRaw("{$column} as k, count(*) as n")->groupBy($column)->pluck('n', 'k');

        return $labels->map(fn (string $label, string $key) => [
            'key' => $key,
            'label' => $label,
            'count' => (int) ($counts[$key] ?? 0),
        ])->values()->all();
    }

    /**
     * Everyone on the projects, with what they finished in the period and
     * what they have open now. Most finished first.
     *
     * @param  Collection<int, int>  $ids
     * @param  Collection<int, Task>  $completed
     * @return list<array<string, mixed>>
     */
    private function people(Collection $ids, \Closure $open, Collection $completed): array
    {
        $done = $completed->whereNotNull('assignee_id')->countBy('assignee_id');
        $openCounts = $open()->whereNotNull('assignee_id')->toBase()
            ->selectRaw('assignee_id, count(*) as n')->groupBy('assignee_id')->pluck('n', 'assignee_id');
        $overdue = $open()->whereNotNull('assignee_id')->whereDate('due_date', '<', today())->toBase()
            ->selectRaw('assignee_id, count(*) as n')->groupBy('assignee_id')->pluck('n', 'assignee_id');

        return User::query()
            ->whereHas('projects', fn (Builder $q) => $q->whereIn('projects.id', $ids))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'completed' => (int) ($done[$u->id] ?? 0),
                'open' => (int) ($openCounts[$u->id] ?? 0),
                'overdue' => (int) ($overdue[$u->id] ?? 0),
            ])
            ->sortBy([['completed', 'desc'], ['open', 'desc']])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, int>  $ids
     * @return list<array<string, mixed>>
     */
    private function byProject(Collection $ids, Carbon $start): array
    {
        $open = fn (Builder $q) => $q->where('status', '!=', TaskStatus::Done);

        return Project::query()
            ->whereIn('id', $ids)
            ->orderBy('name')
            ->withCount([
                'tasks as total',
                'tasks as open' => $open,
                'tasks as overdue' => fn (Builder $q) => $open($q)->whereDate('due_date', '<', today()),
                'tasks as completed' => fn (Builder $q) => $q
                    ->where('status', TaskStatus::Done)
                    ->where('completed_at', '>=', $start),
            ])
            ->get()
            ->map(fn (Project $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'key' => $p->key,
                'color' => $p->color,
                'status_label' => $p->status->getLabel(),
                'total' => (int) $p->total,
                'open' => (int) $p->open,
                'overdue' => (int) $p->overdue,
                'completed' => (int) $p->completed,
                'progress' => $p->total ? (int) round(($p->total - $p->open) / $p->total * 100) : 0,
            ])
            ->all();
    }
}
