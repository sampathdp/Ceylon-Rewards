<?php

declare(strict_types=1);

namespace App\Modules\Membership\Listeners;

use App\Modules\Communication\Enums\NotificationChannel;
use App\Modules\Communication\Enums\NotificationStatus;
use App\Modules\Communication\Models\Notification;
use App\Modules\Membership\Events\MembershipActivated;
use App\Modules\Membership\Events\MembershipExpired;
use App\Modules\Membership\Events\MembershipRenewed;
use App\Modules\Membership\Events\MembershipSuspended;
use App\Modules\Membership\Models\Membership;
use App\Shared\Queue\Queues;
use App\Shared\Queue\RetriesSafely;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Puts a message in the customer's in-app inbox when their membership changes.
 * Runs on the `notifications` queue, after the admin's request has committed, so
 * a slow or failing notification can never fail the admin action.
 */
final class NotifyCustomerOfMembershipChange implements ShouldQueue
{
    use RetriesSafely;

    public string $queue = Queues::NOTIFICATIONS;

    public function handle(MembershipActivated|MembershipRenewed|MembershipSuspended|MembershipExpired $event): void
    {
        $membership = Membership::query()->with('plan:id,name')->find($event->membershipId);
        if ($membership === null) {
            return; // nothing to tell about a row that no longer exists
        }

        [$type, $subject, $body] = match (true) {
            $event instanceof MembershipActivated => [
                'membership.activated',
                'Your membership is active',
                "Your {$membership->plan->name} membership is active until {$membership->expires_at->toFormattedDateString()}.",
            ],
            $event instanceof MembershipRenewed => [
                'membership.renewed',
                'Your membership was renewed',
                "Your {$membership->plan->name} membership now runs until {$membership->expires_at->toFormattedDateString()}.",
            ],
            $event instanceof MembershipExpired => [
                'membership.expired',
                'Your membership has expired',
                "Your {$membership->plan->name} membership ended on {$membership->expires_at->toFormattedDateString()}. Contact us to renew it.",
            ],
            default => [
                'membership.suspended',
                'Your membership is suspended',
                'Your membership has been suspended. Please contact support for details.',
            ],
        };

        $notification = new Notification([
            'user_id' => $membership->customer_id,
            'channel' => NotificationChannel::InApp,
            'type' => $type,
            'subject' => $subject,
            'body' => $body,
        ]);
        $notification->forceFill(['status' => NotificationStatus::Sent, 'sent_at' => now()])->save();
    }
}
