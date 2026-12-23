<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\AddMemberRequest;
use App\Http\Resources\ProjectResource;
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

/**
 * Who is on a project. The owner adds and removes people; anyone else
 * can leave. The owner always stays.
 */
class ProjectMemberController extends Controller
{
    /**
     * Add someone who already has an account, by email.
     */
    /**
     * Add someone by email. People with an account join straight away;
     * anyone else is emailed an invitation to sign up and join.
     */
    public function store(AddMemberRequest $request, Project $project): JsonResponse
    {
        Gate::authorize('addMember', $project);

        if ($member = $request->member()) {
            $project->members()->attach($member, ['role' => 'member']);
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
            'invited_by_id' => $request->user()->id,
        ]);
        $invitation->refreshToken()->save();

        // Extra keys sit beside the project's, which stays unwrapped
        return response()->json([
            ...$this->present($request, $project)->resolve($request),
            'invited' => ['email' => $invitation->email, 'emailed' => InvitationMailer::send($invitation)],
        ], 201);
    }

    public function destroy(Request $request, Project $project, User $user): ProjectResource|Response
    {
        Gate::authorize('removeMember', [$project, $user]);

        abort_unless($project->hasMember($user), 404, 'This person is not on the project.');

        DB::transaction(function () use ($project, $user, $request) {
            $project->tasks()->where('assignee_id', $user->id)->update(['assignee_id' => null]);
            $project->members()->detach($user);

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
