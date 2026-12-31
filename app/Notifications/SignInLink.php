<?php

namespace App\Notifications;

use App\Models\LoginLink;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SignInLink extends Notification
{
    public function __construct(public readonly string $token) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your Ebb sign-in link')
            ->line('Use this link to sign in to Ebb. It works once, for the next '.LoginLink::LIFETIME_MINUTES.' minutes.')
            ->action('Sign in to Ebb', route('session.create', $this->token))
            ->line('If you did not ask for this, you can ignore this email.');
    }
}
