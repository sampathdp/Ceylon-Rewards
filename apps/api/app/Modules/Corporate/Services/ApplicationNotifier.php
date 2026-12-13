<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Services;

use App\Modules\Communication\Enums\NotificationChannel;
use App\Modules\Communication\Enums\NotificationStatus;
use App\Modules\Communication\Models\Notification;
use App\Modules\Corporate\Models\MembershipApplication;

final class ApplicationNotifier
{
    public function send(MembershipApplication $application, string $event): void
    {
        $message = match ($event) {
            'submitted', 'resubmitted' => ['Application received', 'Your membership application is awaiting review.'],
            'approved' => ['Application approved', 'Your membership application has been approved. Your membership will appear when activated.'],
            'rejected' => ['Application update', 'Your membership application was not approved. Review its status in your account.'],
            'additional_information_required' => ['More information requested', 'Your membership application needs more information. Review the request in your account.'],
            'employee_terminated' => ['Employee membership update', 'Your employee eligibility status has changed. Check your account for membership status.'],
            default => null,
        };
        if ($message === null) {
            return;
        }
        [$subject, $body] = $message;
        $notification = new Notification([
            'user_id' => $application->customer_id,
            'channel' => NotificationChannel::InApp,
            'type' => 'membership_application.'.$event,
            'subject' => $subject,
            'body' => $body,
        ]);
        $notification->forceFill(['status' => NotificationStatus::Sent, 'sent_at' => now()])->save();
    }
}
