<?php

declare(strict_types=1);

namespace App\Modules\Communication\Policies;

use App\Modules\Communication\Models\Notification;
use App\Modules\Identity\Models\User;

/** A notification belongs to exactly one user, and only that user may touch it. */
class NotificationPolicy
{
    public function view(User $user, Notification $notification): bool
    {
        return $notification->user_id === $user->id;
    }

    public function update(User $user, Notification $notification): bool
    {
        return $this->view($user, $notification);
    }
}
