<?php

declare(strict_types=1);

namespace App\Modules\Identity\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent to the real owner when someone tries to register their email again. */
class AccountAlreadyExists extends Notification
{
    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $login = rtrim((string) config('api.frontends.web'), '/').'/login';

        return (new MailMessage)
            ->subject('You already have a Ceylon Rewards account')
            ->line('Someone (hopefully you) tried to create an account with this email address, but one already exists.')
            ->action('Sign in', $login)
            ->line('If you forgot your password, use "Forgot password" on the sign-in page. If this was not you, no action is needed.');
    }
}
