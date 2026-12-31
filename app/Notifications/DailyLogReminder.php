<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DailyLogReminder extends Notification
{
    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($notifiable->discreet ? 'You have a reminder' : 'Time to log today')
            ->line($notifiable->discreet ? 'You have a reminder in Ebb.' : 'Take a moment to log how today went.')
            ->action('Open Ebb', route('today'));
    }
}
