<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\AddMemberRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Who is on a project. The owner adds and removes people; anyone else
 * can leave. The owner always stays.
 */
class ProjectMemberController extends Controller
{
    /**
     * Add someone who already has an account, by email.
     */
    public function store(AddMemberRequest $request, Project $project): JsonResponse
    {
        Gate::authorize('addMember', $project);

        $project->members()->attach($request->member(), ['role' => 'member']);

        return $this->present($project)->response()->setStatusCode(201);
    }

    /**
     * Remove a member, or leave the project yourself. Their tasks in this
     * project become unassigned, since only members can be assignees.
     */
    public function destroy(Request $request, Project $project, User $user): ProjectResource|Response
    {
        Gate::authorize('removeMember', [$project, $user]);

        abort_unless($project->hasMember($user), 404, 'This person is not on the project.');

        DB::transaction(function () use ($project, $user) {
            $project->tasks()->where('assignee_id', $user->id)->update(['assignee_id' => null]);
            $project->members()->detach($user);
        });

        // Someone who left can no longer see the project
        if ($user->is($request->user()) && ! $request->user()->is_admin) {
            return response()->noContent();
        }

        return $this->present($project);
    }

    private function present(Project $project): ProjectResource
    {
        return new ProjectResource($project->load(['owner', 'members'])->loadTaskCounts());
    }
}
