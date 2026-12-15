<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

/** An admin's invitation to register, sent to an address that has no account yet. */
class OrganizationInvitation extends Notification
{
    public function __construct(
        private readonly string $organization,
        private readonly string $link,
        private readonly Carbon $expiresAt,
        private readonly ?string $cardNumber = null,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("You are invited to join {$this->organization} on Ceylon Rewards")
            ->line("You have been invited to become a member of {$this->organization} on Ceylon Rewards.");
        if ($this->cardNumber !== null) {
            $mail->line("Card {$this->cardNumber} is reserved for you and is activated once your membership starts.");
        }

        return $mail
            ->action('Create your membership', $this->link)
            ->line('This link works once and expires on '.$this->expiresAt->format('j F Y').'.')
            ->line('If you were not expecting this invitation, you can ignore this email.');
    }
}
