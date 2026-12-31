<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\DailyLogReminder;
use App\Notifications\PeriodReminder;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ebb:send-reminders')]
#[Description('Email the reminders that are due this hour in each user\'s timezone')]
class SendReminders extends Command
{
    /** Local hour for the period reminder. */
    public const PERIOD_HOUR = 9;

    /** Local hour for the daily log reminder: 8 pm. */
    public const DAILY_HOUR = 20;

    /** The period reminder goes out this many days before the expected start. */
    public const DAYS_AHEAD = 2;

    public function handle(): void
    {
        User::query()
            ->whereNotNull('email_verified_at')
            ->where(fn ($q) => $q->where('remind_period', true)->orWhere('remind_daily', true))
            ->each(function (User $user) {
                $hour = CarbonImmutable::now($user->timezone)->hour;

                if ($user->remind_daily && $hour === self::DAILY_HOUR) {
                    $user->notify(new DailyLogReminder);
                }

                if ($user->remind_period && $hour === self::PERIOD_HOUR) {
                    $forecast = $user->forecast();
                    if (! $forecast->active && $forecast->next !== null && $forecast->daysUntilNext() === self::DAYS_AHEAD) {
                        $user->notify(new PeriodReminder);
                    }
                }
            });
    }
}
