<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LoginLink extends Notification
{
    public function __construct(public readonly string $url) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your Bothy login link')
            ->line('Use this link to log in. It works once and expires in 15 minutes.')
            ->action('Log in', $this->url)
            ->line('If you did not ask for this, you can ignore this email.');
    }
}
