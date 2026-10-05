<?php

declare(strict_types=1);

namespace App\Modules\Communication\Http\Controllers;

use App\Modules\Communication\Enums\NotificationChannel;
use App\Modules\Communication\Http\Resources\InboxNotificationResource;
use App\Modules\Communication\Models\Notification;
use App\Modules\Identity\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * The signed-in customer's in-app notifications. Both queries start from the
 * authenticated user's own rows, and the route binding for `{notification}` does
 * too, so another customer's notification id resolves to a 404, not a 403.
 * The policy is a second, independent check.
 */
final class InboxController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        return InboxNotificationResource::collection(
            $user->inboxNotifications()
                ->where('channel', NotificationChannel::InApp->value)
                ->orderByDesc('created_at')->orderByDesc('id')
                ->paginate(25),
        );
    }

    public function markRead(Notification $notification): InboxNotificationResource
    {
        Gate::authorize('update', $notification);

        if ($notification->read_at === null) {
            $notification->forceFill(['read_at' => now()])->save();
        }

        return new InboxNotificationResource($notification);
    }
}
