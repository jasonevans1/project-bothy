<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TripInvite extends Notification
{
    public function __construct(
        public string $tripName,
        public string $inviterName,
        public string $url,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("{$this->inviterName} invited you to {$this->tripName}")
            ->line("{$this->inviterName} has invited you to join {$this->tripName}.")
            ->action('Join the trip', $this->url)
            ->line('This link lasts 7 days.');
    }
}
