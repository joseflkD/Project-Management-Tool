<?php

namespace App\Http\Controllers\Api;

use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ManagedUserResource;
use App\Mail\AccountInvitationMail;
use App\Models\AccessChange;
use App\Models\Project;
use App\Models\ProjectInvitation;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * The Users page: who has an account and what they can get to. Admins only
 * (the "manage-users" gate, on the routes). Which projects someone is on is
 * changed with ProjectMemberController, which admins may use on any project.
 *
 * Someone invited here has an account from the start, so their role and
 * projects can be set before they join. It has no usable password until they
 * choose one through the emailed link (AuthController::acceptInvitation).
 */
class UserController extends Controller
{
    /** Changes shown for one person, newest first. */
    private const CHANGES_LIMIT = 20;

    public function index(): JsonResponse
    {
        $users = User::query()
            ->with(['projects' => fn (Relation $q) => $q->orderBy('projects.name')])
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return response()->json([
            'users' => ManagedUserResource::collection($users),
            // To add people to
            'projects' => Project::where('status', '!=', ProjectStatus::Archived)->orderBy('name')->get(['id', 'name', 'color']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(['admin', 'member'])],
        ], ['email.unique' => 'This person is already on the list.']);

        $user = DB::transaction(function () use ($data, $request) {
            $user = new User;
            $user->forceFill([
                'name' => $data['email'], // until they choose one
                'email' => $data['email'],
                'password' => Str::random(64),
                'is_admin' => $data['role'] === 'admin',
                'invited_at' => now(),
            ])->save();
            AccessChange::record($request->user(), $user, 'invited');

            // Projects they were already invited to: one invitation is enough
            foreach (ProjectInvitation::with('project')->where('email', $user->email)->get() as $invitation) {
                $invitation->project->members()->attach($user, ['role' => $invitation->role]);
                $invitation->delete();
            }

            return $user;
        });

        return $this->invited($request, $user, 201);
    }

    /**
     * Change someone's account role or what they can do with customers, or
     * turn their account off or on.
     */
    public function update(Request $request, User $user): ManagedUserResource
    {
        $data = $request->validate([
            'role' => ['sometimes', Rule::in(['admin', 'member'])],
            'active' => ['sometimes', 'boolean'],
            'customers' => ['sometimes', Rule::in(['none', 'view', 'edit'])],
        ]);

        DB::transaction(function () use ($data, $request, $user) {
            // Locked, so two admins can't demote each other at the same moment
            $admins = User::activeAdmins()->lockForUpdate()->pluck('id');
            $user->refresh();
            $onlyAdmin = $admins->all() === [$user->id];

            if (isset($data['role']) && ($data['role'] === 'admin') !== $user->is_admin) {
                if ($onlyAdmin) {
                    throw ValidationException::withMessages(['role' => 'Tasklane needs at least one admin. Make someone else an admin first.']);
                }
                $user->forceFill(['is_admin' => $data['role'] === 'admin'])->save();
                AccessChange::record($request->user(), $user, 'role_changed', ['role' => $data['role']]);
            }

            if (isset($data['customers']) && $data['customers'] !== $user->customerAccess()) {
                if ($user->is_admin) {
                    throw ValidationException::withMessages(['customers' => 'Admins can always edit customers.']);
                }
                $user->forceFill(['customer_access' => $data['customers'] === 'none' ? null : $data['customers']])->save();
                AccessChange::record($request->user(), $user, 'customers_changed', ['access' => $data['customers']]);
            }

            if (isset($data['active']) && (bool) $data['active'] === $user->isDeactivated()) {
                $this->setActive($request->user(), $user, (bool) $data['active']);
            }
        });

        return $this->present($user);
    }

    private function setActive(User $actor, User $user, bool $active): void
    {
        if (! $active && $user->is($actor)) {
            throw ValidationException::withMessages(['active' => "You can't deactivate yourself."]);
        }
        if (! $active && $user->isInvited()) {
            throw ValidationException::withMessages(['active' => "They haven't joined yet. Cancel the invitation instead."]);
        }

        $user->forceFill(['deactivated_at' => $active ? null : now()])->save();
        if (! $active) {
            $user->tokens()->delete(); // logs them out everywhere
        }
        AccessChange::record($actor, $user, $active ? 'reactivated' : 'deactivated');
    }

    /**
     * Email someone a link to choose a new password. Their current one works
     * until they do.
     */
    public function sendPasswordReset(Request $request, User $user): JsonResponse
    {
        if ($user->isInvited() || $user->isDeactivated()) {
            throw ValidationException::withMessages(['user' => "This account isn't active."]);
        }

        try {
            $status = Password::sendResetLink(['email' => $user->email]);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['emailed' => false]);
        }
        if ($status === Password::RESET_THROTTLED) {
            throw ValidationException::withMessages(['user' => 'A link was sent less than a minute ago. Try again shortly.']);
        }
        AccessChange::record($request->user(), $user, 'password_reset_sent');

        return response()->json(['emailed' => config('mail.default') !== 'log']);
    }

    /** Send the invitation again. Only the newest link works. */
    public function resendInvitation(Request $request, User $user): JsonResponse
    {
        abort_unless($user->isInvited(), 404, 'They have already joined.');

        $user->forceFill(['invited_at' => now()])->save();
        AccessChange::record($request->user(), $user, 'invited_again');

        return $this->invited($request, $user);
    }

    /** Cancel an invitation, which removes the account waiting for it. */
    public function cancelInvitation(User $user): Response
    {
        DB::transaction(function () use ($user) {
            $pending = User::whereKey($user->id)->whereNotNull('invited_at')->lockForUpdate()->first();
            abort_unless($pending, 404, 'They have already joined.');

            Password::broker('invitations')->deleteToken($pending);
            $pending->delete(); // tasks given to them become unassigned
        });

        return response()->noContent();
    }

    public function changes(User $user): JsonResponse
    {
        $changes = AccessChange::with('actor')->where('user_id', $user->id)->latest('id')->limit(self::CHANGES_LIMIT)->get();

        return response()->json($changes->map(fn (AccessChange $change) => [
            'id' => $change->id,
            'type' => $change->type,
            'details' => (object) ($change->properties ?? []),
            'by' => $change->actor?->name,
            'created_at' => $change->created_at?->toIso8601String(),
        ]));
    }

    /**
     * Email the link and say whether it went out. If it didn't, the link
     * comes back too, so the admin can send it themselves.
     */
    private function invited(Request $request, User $user, int $status = 200): JsonResponse
    {
        $token = Password::broker('invitations')->createToken($user);
        $url = rtrim((string) config('app.frontend_url'), '/').'/join?'.http_build_query(['token' => $token, 'email' => $user->email]);

        try {
            Mail::to($user->email)->send(new AccountInvitationMail($request->user()->name, $url));
            $emailed = config('mail.default') !== 'log';
        } catch (Throwable $e) {
            report($e);
            $emailed = false;
        }

        return response()->json([
            'user' => $this->present($user),
            'emailed' => $emailed,
            ...$emailed ? [] : ['url' => $url],
        ], $status);
    }

    private function present(User $user): ManagedUserResource
    {
        return new ManagedUserResource($user->load(['projects' => fn (Relation $q) => $q->orderBy('projects.name')]));
    }
}
