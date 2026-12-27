<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\AddMemberRequest;
use App\Http\Resources\ProjectResource;
use App\Models\AccessChange;
use App\Models\Activity;
use App\Models\Project;
use App\Models\ProjectInvitation;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\InvitationMailer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Who is on a project. The owner adds and removes people and says who can
 * only look (viewers); anyone else
 * can leave. The owner always stays.
 */
class ProjectMemberController extends Controller
{
    /**
     * Add someone by email. People with an account join straight away;
     * anyone else is emailed an invitation to sign up and join.
     */
    public function store(AddMemberRequest $request, Project $project): JsonResponse
    {
        Gate::authorize('addMember', $project);

        $role = $request->input('role', 'member');

        if ($member = $request->member()) {
            $project->members()->attach($member, ['role' => $role]);
            AccessChange::record($request->user(), $member, 'project_added', ['project' => $project->name, 'role' => $role]);
            Activity::record($request->user(), $project, 'member.added', properties: ['member' => ['id' => $member->id, 'name' => $member->name]]);
            UserNotification::addedToProject($request->user(), $project, $member);

            return response()->json([
                ...$this->present($request, $project)->resolve($request),
                'added' => ['name' => $member->name],
            ], 201);
        }

        $invitation = new ProjectInvitation([
            'project_id' => $project->id,
            'email' => $request->input('email'),
            'role' => $role,
            'invited_by_id' => $request->user()->id,
        ]);
        $invitation->refreshToken()->save();

        // Extra keys sit beside the project's, which stays unwrapped
        return response()->json([
            ...$this->present($request, $project)->resolve($request),
            'invited' => ['email' => $invitation->email, 'emailed' => InvitationMailer::send($invitation)],
        ], 201);
    }

    /**
     * Make someone a member or a viewer. Viewers can't change tasks, so the
     * open ones they had go back to nobody.
     */
    public function update(Request $request, Project $project, User $user): JsonResponse
    {
        Gate::authorize('addMember', $project);
        $role = $request->validate(['role' => ['required', Rule::in(['member', 'viewer'])]])['role'];

        $current = $project->roleOf($user);
        abort_unless($current, 404, 'This person is not on the project.');
        if ($current === 'owner') {
            throw ValidationException::withMessages(['role' => "The owner's role can't be changed."]);
        }

        $unassigned = 0;
        if ($role !== $current) {
            $unassigned = DB::transaction(function () use ($project, $user, $role, $request) {
                $project->members()->updateExistingPivot($user->id, ['role' => $role]);
                Activity::record($request->user(), $project, 'member.role_changed', properties: ['member' => ['id' => $user->id, 'name' => $user->name], 'role' => $role]);
                AccessChange::record($request->user(), $user, 'project_role_changed', ['project' => $project->name, 'role' => $role]);

                return $role === 'viewer' ? $project->unassignOpenTasks($user) : 0;
            });
        }

        return response()->json([
            ...$this->present($request, $project)->resolve($request),
            'unassigned' => $unassigned,
        ]);
    }

    public function destroy(Request $request, Project $project, User $user): ProjectResource|Response
    {
        Gate::authorize('removeMember', [$project, $user]);

        abort_unless($project->hasMember($user), 404, 'This person is not on the project.');

        DB::transaction(function () use ($project, $user, $request) {
            $project->tasks()->where('assignee_id', $user->id)->update(['assignee_id' => null]);
            $project->members()->detach($user);
            AccessChange::record($request->user(), $user, 'project_removed', ['project' => $project->name]);

            $user->is($request->user())
                ? Activity::record($user, $project, 'member.left')
                : Activity::record($request->user(), $project, 'member.removed', properties: ['member' => ['id' => $user->id, 'name' => $user->name]]);
        });

        // Someone who left can no longer see the project
        if ($user->is($request->user()) && ! $request->user()->is_admin) {
            return response()->noContent();
        }

        return $this->present($request, $project);
    }

    private function present(Request $request, Project $project): ProjectResource
    {
        return new ProjectResource($project->loadForDisplay($request->user()));
    }
}
