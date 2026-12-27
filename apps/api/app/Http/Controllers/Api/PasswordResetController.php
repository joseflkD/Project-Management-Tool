<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\AccessChange;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * "Forgot password?" for the web app. The emailed link opens the web app's
 * /reset-password page (see AppServiceProvider), which posts the token back
 * here with the new password. Links last config('auth.passwords.users.expire')
 * minutes and work once.
 */
class PasswordResetController extends Controller
{
    /**
     * The answer is the same whether or not the email has an account, and
     * when a link was asked for too recently, so this can't be used to find
     * out who has an account.
     */
    public function sendLink(ForgotPasswordRequest $request): JsonResponse
    {
        try {
            // Not for deactivated accounts, which couldn't log in with it
            Password::sendResetLink(['email' => $request->string('email')->lower()->value(), 'deactivated_at' => null]);
        } catch (Throwable $e) {
            // A mail server that's down; logged so it can be fixed
            report($e);
        }

        return response()->json([
            'message' => "If there's a Tasklane account for that email, we've sent it a link to reset the password.",
        ]);
    }

    /**
     * Setting a new password logs the account out everywhere, in case the
     * reset was because someone else had the old one.
     */
    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset(
            [...$request->safe()->only(['token', 'password', 'password_confirmation']), 'email' => $request->string('email')->lower()->value()],
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                $user->tokens()->delete();

                // Invited, but came this way instead: that's joining too
                if ($user->isInvited()) {
                    $user->forceFill(['invited_at' => null])->save();
                    Password::broker('invitations')->deleteToken($user);
                    AccessChange::record($user, $user, 'joined');
                }

                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'token' => "This reset link isn't valid any more. It may have expired or already been used, so ask for a new one.",
            ]);
        }

        return response()->json(['message' => 'Your password has been changed.']);
    }
}
