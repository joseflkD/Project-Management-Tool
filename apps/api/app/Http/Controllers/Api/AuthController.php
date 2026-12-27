<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AcceptInvitationRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\AccessChange;
use App\Models\User;
use App\Support\DeviceName;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

/**
 * Token auth for the Nuxt app (see apps/web/app/composables/useAuth.ts).
 * Each successful login or sign-up issues a Sanctum personal access token.
 */
class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create($request->safe()->only(['name', 'email', 'password']));

        return $this->tokenResponse($request, $user, 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->string('email')->lower()->value())->first();

        if (! $user || ! Hash::check($request->string('password')->value(), $user->password)) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }
        // Only said to someone with the right password
        if ($user->isDeactivated()) {
            throw ValidationException::withMessages([
                'email' => 'This account has been deactivated. Ask an admin to turn it back on.',
            ]);
        }

        return $this->tokenResponse($request, $user);
    }

    /**
     * Someone an admin invited opens the emailed link, says who they are,
     * chooses a password and is logged in.
     */
    public function acceptInvitation(AcceptInvitationRequest $request): JsonResponse
    {
        $accepted = null;
        $status = Password::broker('invitations')->reset(
            [...$request->safe()->only(['token', 'password', 'password_confirmation']), 'email' => $request->string('email')->lower()->value()],
            function (User $user, string $password) use ($request, &$accepted) {
                $user->forceFill([
                    'name' => $request->validated('name'),
                    'password' => $password,
                    'email_verified_at' => now(), // the link came by email
                    'invited_at' => null,
                ])->save();
                AccessChange::record($user, $user, 'joined');
                $accepted = $user;
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'token' => "This invitation isn't valid any more. It may have expired, been used or been replaced by a newer one.",
            ]);
        }

        return $this->tokenResponse($request, $accepted);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    /**
     * The token is named after the browser and system, so Settings can list
     * where the user is logged in.
     */
    private function tokenResponse(Request $request, User $user, int $status = 200): JsonResponse
    {
        return response()->json([
            'token' => $user->createToken(DeviceName::from($request->userAgent()))->plainTextToken,
            'user' => new UserResource($user),
        ], $status);
    }
}
