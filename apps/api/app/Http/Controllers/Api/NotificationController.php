<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserNotificationResource;
use App\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The bell: what teammates did that the user should know about.
 */
class NotificationController extends Controller
{
    /** How many the list shows. */
    private const LATEST = 30;

    /**
     * The latest ones, newest first, and how many are unread in all.
     */
    public function index(Request $request): JsonResponse
    {
        $latest = UserNotification::for($request->user())
            ->with(['actor', 'project', 'task'])
            ->latest('id')
            ->limit(self::LATEST)
            ->get();

        return response()->json([
            'data' => UserNotificationResource::collection($latest)->resolve($request),
            'unread' => UserNotification::for($request->user())->whereNull('read_at')->count(),
        ]);
    }

    public function read(Request $request, int $notification): Response
    {
        $found = UserNotification::for($request->user())->findOrFail($notification);

        if (! $found->read_at) {
            $found->update(['read_at' => now()]);
        }

        return response()->noContent();
    }

    /**
     * Mark everything up to `up_to` (the newest one the user can see) as
     * read, so one that arrives in the meantime stays new.
     */
    public function readAll(Request $request): Response
    {
        $upTo = $request->validate(['up_to' => ['required', 'integer', 'min:1']])['up_to'];

        UserNotification::for($request->user())
            ->whereNull('read_at')
            ->where('id', '<=', $upTo)
            ->update(['read_at' => now()]);

        return response()->noContent();
    }
}
