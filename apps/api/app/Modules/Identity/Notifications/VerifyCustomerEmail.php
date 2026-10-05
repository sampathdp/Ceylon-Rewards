<?php

declare(strict_types=1);

namespace App\Modules\Identity\Notifications;

use App\Modules\Identity\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * Email verification link. The link is signed, expires, and identifies the user
 * by public id (never the numeric id); the hash binds it to the current email so
 * changing the address invalidates old links.
 */
class VerifyCustomerEmail extends Notification
{
    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Verify your Ceylon Rewards email address')
            ->line('Please confirm your email address to finish setting up your account.')
            ->action('Verify email address', self::url($notifiable))
            ->line('This link expires in 60 minutes. If you did not create an account, you can ignore this email.');
    }

    public static function url(User $user): string
    {
        return URL::temporarySignedRoute(
            'customer.verification.verify',
            Carbon::now()->addMinutes(60),
            ['user' => $user->public_id, 'hash' => sha1($user->getEmailForVerification())],
        );
    }
}
