<?php

declare(strict_types=1);

namespace App\Modules\Identity\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent to the OLD address after a change, so an account takeover cannot go unnoticed. */
class EmailAddressChanged extends Notification
{
    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $reset = rtrim((string) config('api.frontends.web'), '/').'/forgot-password';

        return (new MailMessage)
            ->subject('Your Ceylon Rewards email address was changed')
            ->line('The email address on your Ceylon Rewards account was just changed. This address no longer receives account email.')
            ->line('If you made this change, no action is needed. If you did not, reset your password right away.')
            ->action('Reset password', $reset);
    }
}
