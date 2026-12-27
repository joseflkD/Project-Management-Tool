<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProjectResource;
use App\Models\Activity;
use App\Models\Project;
use App\Models\ProjectInvitation;
use App\Models\User;
use App\Support\InvitationMailer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Managing a project's pending invitations (owner), and opening and
 * accepting one from its emailed link (the person invited).
 */
class ProjectInvitationController extends Controller
{
    /** Send it again, with a fresh link and expiry. The old link stops working. */
    public function resend(Request $request, Project $project, ProjectInvitation $invitation): JsonResponse
    {
        Gate::authorize('addMember', $project);

        $invitation->refreshToken()->save();
        $emailed = InvitationMailer::send($invitation);

        return response()->json([
            ...(new ProjectResource($project->loadForDisplay($request->user())))->resolve($request),
            'invited' => ['email' => $invitation->email, 'emailed' => $emailed],
        ]);
    }

    public function destroy(Request $request, Project $project, ProjectInvitation $invitation): ProjectResource
    {
        Gate::authorize('addMember', $project);

        $invitation->delete();

        return new ProjectResource($project->loadForDisplay($request->user()));
    }

    /**
     * What the invitation page shows, for anyone holding the link. Says
     * whether the email has an account, so the page can offer log in or
     * sign up.
     */
    public function show(string $token): JsonResponse
    {
        $invitation = $this->find($token);

        return response()->json([
            'email' => $invitation->email,
            'project' => ['name' => $invitation->project->name, 'key' => $invitation->project->key, 'color' => $invitation->project->color],
            'invited_by' => $invitation->invitedBy?->name,
            'expires_at' => $invitation->expires_at->toIso8601String(),
            'expired' => $invitation->isExpired(),
            'has_account' => User::where('email', $invitation->email)->exists(),
        ]);
    }

    /**
     * Join the project. Only the account with the invited email can, so a
     * forwarded link doesn't let someone else in.
     */
    public function accept(Request $request, string $token): JsonResponse
    {
        $invitation = $this->find($token);
        $user = $request->user();

        abort_if($invitation->isExpired(), 410, 'This invitation has expired. Ask for a new one.');
        abort_unless(
            $user->email === $invitation->email,
            403,
            "This invitation is for {$invitation->email}, but you're logged in as {$user->email}.",
        );

        $project = $invitation->project;
        DB::transaction(function () use ($invitation, $project, $user) {
            if (! $project->hasMember($user)) {
                $project->members()->attach($user, ['role' => $invitation->role]);
                Activity::record($user, $project, 'member.joined');
            }
            $invitation->delete();
        });

        return response()->json(['project_id' => $project->id]);
    }

    private function find(string $token): ProjectInvitation
    {
        $invitation = ProjectInvitation::findByToken($token);
        abort_unless($invitation, 404, "This invitation link isn't valid. It may have been cancelled or replaced by a newer one.");

        return $invitation->load(['project', 'invitedBy']);
    }
}
