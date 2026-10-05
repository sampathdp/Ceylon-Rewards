<?php

declare(strict_types=1);

namespace App\Modules\Identity\Notifications;

use App\Modules\Identity\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * Sent to the NEW address. Opening the link proves the owner controls it. The link
 * is signed (tamper-proof, expiring), names the account by public id, carries the
 * new address inside the signature, and is bound to the address being replaced, so
 * it stops working if the email changed in the meantime.
 */
class ConfirmEmailChange extends Notification
{
    public function __construct(private readonly string $url) {}

    public static function url(User $user, string $newEmail): string
    {
        return URL::temporarySignedRoute(
            'customer.email-change.confirm',
            Carbon::now()->addMinutes(60),
            ['user' => $user->public_id, 'hash' => sha1($user->email), 'email' => $newEmail],
        );
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirm your new Ceylon Rewards email address')
            ->line('Someone asked to use this address for a Ceylon Rewards account.')
            ->action('Confirm email address', $this->url)
            ->line('This link expires in 60 minutes. If this was not you, ignore this email and nothing will change.');
    }
}
