<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\ActivityController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChecklistItemController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\CustomerFileController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\LabelController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\ProjectInvitationController;
use App\Http\Controllers\Api\ProjectMemberController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SearchController;
use App\Http\Controllers\Api\TaskAttachmentController;
use App\Http\Controllers\Api\TaskCommentController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\TeamController;
use App\Http\Controllers\Api\TimelineController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login']);
        Route::post('accept-invitation', [AuthController::class, 'acceptInvitation']);
    });

    // "Forgot password?": sending emails is limited more tightly
    Route::post('forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1');
    Route::post('reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

// Opening an invitation link works before logging in; accepting needs the account
Route::get('invitations/{token}', [ProjectInvitationController::class, 'show'])->middleware('throttle:30,1');
Route::post('invitations/{token}/accept', [ProjectInvitationController::class, 'accept'])->middleware(['auth:sanctum', 'throttle:30,1']);

Route::middleware('auth:sanctum')->prefix('account')->group(function () {
    // These check the password, so they're rate limited like login
    Route::middleware('throttle:10,1')->group(function () {
        Route::patch('profile', [AccountController::class, 'updateProfile']);
        Route::put('password', [AccountController::class, 'updatePassword']);
        Route::delete('/', [AccountController::class, 'destroy']);
    });
    Route::get('sessions', [AccountController::class, 'sessions']);
    Route::delete('sessions', [AccountController::class, 'destroyOtherSessions']);
    Route::delete('sessions/{session}', [AccountController::class, 'destroySession'])->whereNumber('session');
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('timeline', TimelineController::class);
    Route::get('dashboard/stats', [DashboardController::class, 'stats']);
    Route::get('dashboard/activity', [ActivityController::class, 'recent']);
    Route::get('reports', ReportController::class);
    Route::get('search', SearchController::class)->middleware('throttle:60,1');

    Route::post('tasks/{task}/attachments', [TaskAttachmentController::class, 'store'])->whereNumber('task')->middleware('throttle:30,1');
    Route::delete('attachments/{attachment}', [TaskAttachmentController::class, 'destroy'])->whereNumber('attachment');

    Route::post('tasks/{task}/checklist', [ChecklistItemController::class, 'store'])->whereNumber('task')->middleware('throttle:60,1');
    Route::put('tasks/{task}/checklist/order', [ChecklistItemController::class, 'reorder'])->whereNumber('task')->middleware('throttle:60,1');
    Route::patch('checklist-items/{checklistItem}', [ChecklistItemController::class, 'update'])->whereNumber('checklistItem')->middleware('throttle:120,1');
    Route::delete('checklist-items/{checklistItem}', [ChecklistItemController::class, 'destroy'])->whereNumber('checklistItem');

    Route::get('tasks/{task}/comments', [TaskCommentController::class, 'index'])->whereNumber('task');
    Route::post('tasks/{task}/comments', [TaskCommentController::class, 'store'])->whereNumber('task')->middleware('throttle:30,1');
    Route::patch('comments/{comment}', [TaskCommentController::class, 'update'])->whereNumber('comment')->middleware('throttle:30,1');
    Route::delete('comments/{comment}', [TaskCommentController::class, 'destroy'])->whereNumber('comment');

    Route::get('notifications', [NotificationController::class, 'index']);
    Route::post('notifications/read-all', [NotificationController::class, 'readAll']);
    Route::post('notifications/{notification}/read', [NotificationController::class, 'read'])->whereNumber('notification');

    Route::get('team', [TeamController::class, 'index']);
    Route::get('team/{user}/tasks', [TeamController::class, 'tasks'])->whereNumber('user');

    Route::get('tasks/my', [TaskController::class, 'mine']);
    Route::get('tasks/my/counts', [TaskController::class, 'myCounts']);
    Route::post('projects/{project}/tasks', [TaskController::class, 'store']);
    Route::get('tasks/{task}', [TaskController::class, 'show'])->whereNumber('task');
    Route::patch('tasks/{task}', [TaskController::class, 'update'])->whereNumber('task');
    Route::delete('tasks/{task}', [TaskController::class, 'destroy'])->whereNumber('task');
    Route::post('tasks/{task}/move', [TaskController::class, 'move'])->whereNumber('task');

    Route::apiResource('projects', ProjectController::class);
    Route::get('projects/{project}/tasks', [ProjectController::class, 'tasks']);
    Route::get('projects/{project}/activity', [ActivityController::class, 'project']);
    Route::get('projects/{project}/labels', [LabelController::class, 'index']);
    Route::post('projects/{project}/labels', [LabelController::class, 'store'])->middleware('throttle:30,1');
    Route::patch('labels/{label}', [LabelController::class, 'update'])->whereNumber('label');
    Route::delete('labels/{label}', [LabelController::class, 'destroy'])->whereNumber('label');
    // Adding by email says whether an account exists, so keep it slow to probe
    Route::post('projects/{project}/members', [ProjectMemberController::class, 'store'])->middleware('throttle:30,1');
    Route::patch('projects/{project}/members/{user}', [ProjectMemberController::class, 'update']);
    Route::delete('projects/{project}/members/{user}', [ProjectMemberController::class, 'destroy']);
    Route::scopeBindings()->group(function () {
        Route::post('projects/{project}/invitations/{invitation}/resend', [ProjectInvitationController::class, 'resend'])->middleware('throttle:10,1');
        Route::delete('projects/{project}/invitations/{invitation}', [ProjectInvitationController::class, 'destroy']);
    });
});

// Customers, for admins and whoever they give access (CustomerPolicy)
Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('customers', CustomerController::class)->whereNumber('customer');
    Route::post('customers/{customer}/files', [CustomerFileController::class, 'store'])->whereNumber('customer')->middleware('throttle:30,1');
    Route::delete('customer-files/{file}', [CustomerFileController::class, 'destroy'])->whereNumber('file');
});

// The Users page, for admins
Route::middleware(['auth:sanctum', 'can:manage-users'])->prefix('users')->group(function () {
    Route::get('/', [UserController::class, 'index']);
    Route::patch('{user}', [UserController::class, 'update'])->whereNumber('user');
    Route::get('{user}/changes', [UserController::class, 'changes'])->whereNumber('user');
    Route::delete('{user}/invitation', [UserController::class, 'cancelInvitation'])->whereNumber('user');
    // These send emails
    Route::middleware('throttle:20,1')->group(function () {
        Route::post('/', [UserController::class, 'store']);
        Route::post('{user}/invitation', [UserController::class, 'resendInvitation'])->whereNumber('user');
        Route::post('{user}/password-reset', [UserController::class, 'sendPasswordReset'])->whereNumber('user');
    });
});

// A task's file, through a signed link from TaskAttachmentResource (no token,
// so it works in <img src> and plain download links).
Route::get('attachments/{attachment}', [TaskAttachmentController::class, 'show'])
    ->whereNumber('attachment')
    ->middleware(['signed', 'throttle:120,1'])
    ->name('attachments.show');

// A customer's file, the same way
Route::get('customer-files/{file}', [CustomerFileController::class, 'show'])
    ->whereNumber('file')
    ->middleware(['signed', 'throttle:120,1'])
    ->name('customer-files.show');
