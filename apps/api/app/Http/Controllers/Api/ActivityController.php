<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ActivityResource;
use App\Models\Activity;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * Activity feeds, newest first, from projects the user is a member of.
 */
class ActivityController extends Controller
{
    /** Entries on the dashboard. */
    private const RECENT = 12;

    /** Entries per page on a project. */
    private const PAGE = 25;

    /**
     * The latest entries across the user's projects, for the dashboard.
     */
    public function recent(Request $request): AnonymousResourceCollection
    {
        $entries = Activity::visibleTo($request->user())
            ->with(['user', 'project'])
            ->latest('id')
            ->limit(self::RECENT)
            ->get();

        return ActivityResource::collection($entries);
    }

    /**
     * One project's entries. ?before=<id> gives the page after that entry.
     */
    public function project(Request $request, Project $project): JsonResponse
    {
        Gate::authorize('view', $project);

        $before = $request->validate(['before' => ['sometimes', 'integer', 'min:1']])['before'] ?? null;

        $entries = $project->activities()
            ->with('user')
            ->when($before, fn ($q) => $q->where('id', '<', $before))
            ->latest('id')
            ->limit(self::PAGE + 1)
            ->get()
            ->each->setRelation('project', $project);

        return response()->json([
            'data' => ActivityResource::collection($entries->take(self::PAGE))->resolve($request),
            'has_more' => $entries->count() > self::PAGE,
        ]);
    }
}
