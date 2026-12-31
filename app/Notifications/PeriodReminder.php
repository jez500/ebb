<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PeriodReminder extends Notification
{
    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /** Discreet wording keeps the subject and body free of anything about periods. */
    public function toMail(object $notifiable): MailMessage
    {
        if ($notifiable->discreet) {
            return (new MailMessage)
                ->subject('You have a reminder')
                ->line('You have a reminder in Ebb.')
                ->action('Open Ebb', route('today'));
        }

        return (new MailMessage)
            ->subject('Period likely in 2 days')
            ->line('Based on what you have logged, your next period is likely in 2 days.')
            ->action('Open Ebb', route('today'));
    }
}
