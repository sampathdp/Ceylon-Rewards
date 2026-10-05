<?php

declare(strict_types=1);

namespace App\Modules\Identity\Notifications;

use App\Modules\Identity\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Password reset email. The link opens the website's reset page; the token never touches a URL path we log. */
class ResetCustomerPassword extends Notification
{
    public function __construct(private readonly string $token) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $url = rtrim((string) config('api.frontends.web'), '/').'/reset-password?'.http_build_query([
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        return (new MailMessage)
            ->subject('Reset your Ceylon Rewards password')
            ->line('We received a request to reset your password.')
            ->action('Choose a new password', $url)
            ->line('This link expires in 60 minutes and can be used once. If you did not ask for this, no action is needed.');
    }
}
