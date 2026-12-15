<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UpdatePasswordRequest;
use App\Http\Requests\Account\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * The signed-in user's own account: profile, password, where they're
 * logged in, and deleting the account.
 */
class AccountController extends Controller
{
    public function updateProfile(UpdateProfileRequest $request): UserResource
    {
        $user = $request->user();
        $user->fill($request->safe()->only(['name', 'email']));
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        $user->save();

        return new UserResource($user);
    }

    /**
     * Changing the password logs out every other session, in case the old
     * one was known to someone else.
     */
    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update(['password' => $request->validated('password')]);
        $loggedOut = $this->otherTokens($request)->delete();

        return response()->json(['logged_out' => $loggedOut]);
    }

    public function sessions(Request $request): JsonResponse
    {
        $current = $request->user()->currentAccessToken()->id;

        $sessions = $request->user()->tokens()
            ->orderByRaw('id = ? desc', [$current])
            ->orderByDesc('last_used_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (PersonalAccessToken $token) => [
                'id' => $token->id,
                // Tokens from before devices were recorded are just called "web"
                'device' => $token->name === 'web' ? 'Unknown device' : $token->name,
                'created_at' => $token->created_at?->toIso8601String(),
                'last_used_at' => $token->last_used_at?->toIso8601String(),
                'expires_at' => $token->expires_at?->toIso8601String(),
                'current' => $token->id === $current,
            ]);

        return response()->json($sessions);
    }

    /**
     * Log out one other session. To end the current one, log out instead.
     */
    public function destroySession(Request $request, int $session): Response
    {
        $deleted = $this->otherTokens($request)->whereKey($session)->delete();
        abort_unless($deleted, 404);

        return response()->noContent();
    }

    public function destroyOtherSessions(Request $request): JsonResponse
    {
        return response()->json(['logged_out' => $this->otherTokens($request)->delete()]);
    }

    /**
     * Delete the account. Projects only this user is on go with it; their
     * tasks elsewhere are unassigned. Projects shared with others must be
     * deleted first (ownership can't be handed over yet), and the last
     * admin can't leave the admin panel without one.
     */
    public function destroy(Request $request): Response
    {
        $request->validate(
            ['password' => ['required', 'string', 'current_password:sanctum']],
            ['password.current_password' => "That isn't your password."],
        );

        $user = $request->user();

        $shared = $user->ownedProjects()->has('members', '>', 1)->orderBy('name')->pluck('name');
        if ($shared->isNotEmpty()) {
            throw ValidationException::withMessages([
                'password' => 'You own '.($shared->count() === 1 ? 'a project' : 'projects')." other people are on ({$shared->join(', ', ' and ')}). Delete ".($shared->count() === 1 ? 'it' : 'them').' first, or ask an admin to change the owner.',
            ]);
        }

        if ($user->is_admin && User::where('is_admin', true)->count() === 1) {
            throw ValidationException::withMessages([
                'password' => "You're the only admin. Make someone else an admin in the admin panel first.",
            ]);
        }

        DB::transaction(function () use ($user) {
            $user->ownedProjects()->get()->each->delete(); // only theirs, by the check above
            $user->tokens()->delete();
            $user->delete(); // their tasks elsewhere become unassigned
        });

        return response()->noContent();
    }

    private function otherTokens(Request $request)
    {
        return $request->user()->tokens()->whereKeyNot($request->user()->currentAccessToken()->id);
    }
}
