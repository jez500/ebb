<?php

namespace App\Models;

use App\Cycle\Day;
use App\Cycle\Entry;
use App\Cycle\Forecast;
use App\Notifications\SignInLink;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'email',
        'timezone',
        'usual_cycle',
        'usual_period',
        'remind_period',
        'remind_daily',
        'discreet',
        'show_fertile',
    ];

    /** Matches the column defaults, so a new model has them before it is reloaded. */
    protected $attributes = [
        'timezone' => 'UTC',
        'usual_cycle' => 28,
        'usual_period' => 5,
        'remind_period' => true,
        'remind_daily' => false,
        'discreet' => true,
        'show_fertile' => true,
    ];

    protected $hidden = [
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'usual_cycle' => 'integer',
            'usual_period' => 'integer',
            'remind_period' => 'boolean',
            'remind_daily' => 'boolean',
            'discreet' => 'boolean',
            'show_fertile' => 'boolean',
            'dismissed_suggestions' => 'array',
        ];
    }

    /** @return HasMany<Period, $this> */
    public function periods(): HasMany
    {
        return $this->hasMany(Period::class);
    }

    /** @return HasMany<DayLog, $this> */
    public function dayLogs(): HasMany
    {
        return $this->hasMany(DayLog::class);
    }

    /** @return HasMany<LoginLink, $this> */
    public function loginLinks(): HasMany
    {
        return $this->hasMany(LoginLink::class);
    }

    /** Records that a suggested past period was not a period, so Ebb stops suggesting it. */
    public function dismissSuggestion(string $start): void
    {
        $this->forceFill([
            'dismissed_suggestions' => array_values(array_unique([...($this->dismissed_suggestions ?? []), $start])),
        ])->save();
    }

    public function sendLoginLink(): void
    {
        $this->notify(new SignInLink(LoginLink::issue($this)));
    }

    public function today(): int
    {
        return Day::today($this->timezone);
    }

    public function forecast(?int $today = null): Forecast
    {
        return new Forecast(
            $this->periods()->get()->map(fn (Period $p) => $p->toSpan())->all(),
            $today ?? $this->today(),
            $this->usual_cycle,
            $this->usual_period,
            $this->show_fertile,
        );
    }

    /** @return array<int, Entry> keyed by day */
    public function entries(int $from, int $to): array
    {
        return $this->dayLogs()
            ->whereBetween('day', [Day::toString($from), Day::toString($to)])
            ->get()
            ->mapWithKeys(fn (DayLog $log) => [Day::fromDate($log->day) => $log->toEntry()])
            ->all();
    }

    public function entry(int $day): Entry
    {
        return $this->entries($day, $day)[$day] ?? new Entry;
    }
}
