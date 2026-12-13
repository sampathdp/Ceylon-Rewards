<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Communication\Enums\NotificationChannel;
use App\Modules\Communication\Enums\NotificationStatus;
use App\Modules\Communication\Models\Notification;
use App\Modules\Membership\Models\Membership;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('memberships:notify-expiring')]
#[Description('Send one in-app reminder for each current membership expiry date')]
class SendMembershipExpiryReminders extends Command
{
    public function handle(): int
    {
        $days = max(1, (int) config('membership.expiry_reminder_days', 30));
        $sent = 0;
        Membership::query()->where('status', 'active')
            ->whereBetween('expires_at', [now(), now()->addDays($days)])
            ->select(['id', 'customer_id', 'expires_at'])
            ->chunkById(200, function ($memberships) use (&$sent): void {
                foreach ($memberships as $membership) {
                    $body = 'Your membership is due to expire on '.$membership->expires_at->toDateString().'. Check your account for renewal options.';
                    if (Notification::query()->where('user_id', $membership->customer_id)
                        ->where('type', 'membership.expiry_reminder')->where('body', $body)->exists()) {
                        continue;
                    }
                    $notification = new Notification([
                        'user_id' => $membership->customer_id, 'channel' => NotificationChannel::InApp,
                        'type' => 'membership.expiry_reminder', 'subject' => 'Membership expiry approaching',
                        'body' => $body,
                    ]);
                    $notification->forceFill(['status' => NotificationStatus::Sent, 'sent_at' => now()])->save();
                    $sent++;
                }
            });
        $this->components->twoColumnDetail('Expiry reminders sent', (string) $sent);

        return self::SUCCESS;
    }
}
