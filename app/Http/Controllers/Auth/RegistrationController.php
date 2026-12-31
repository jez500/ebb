<?php

namespace App\Http\Controllers\Auth;

use App\Cycle\Day;
use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RegistrationController extends Controller
{
    /** Onboarding lets someone pick a first day in this month or the two before it. */
    private const MONTHS_BACK = 2;

    public function create(): Response
    {
        return Inertia::render('Onboarding', [
            'earliest_month' => CarbonImmutable::now()->startOfMonth()->subMonths(self::MONTHS_BACK)->format('Y-m'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['timezone' => ['required', 'timezone:all']]);
        $timezone = $request->string('timezone')->toString();
        $today = Day::today($timezone);
        $earliest = Day::fromDate(Day::toDate($today)->startOfMonth()->subMonths(self::MONTHS_BACK));

        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'last_period_start' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.Day::toString($earliest), 'before_or_equal:'.Day::toString($today)],
            'usual_period' => ['required', 'integer', 'between:1,12'],
            'usual_cycle' => ['required', 'integer', 'between:18,60'],
            'timezone' => ['required', Rule::in([$timezone])],
        ]);
        $email = strtolower($data['email']);

        $user = User::where('email', $email)->first();

        if (! $user) {
            $user = User::create([...$data, 'email' => $email]);

            if ($data['last_period_start'] ?? null) {
                $start = Day::fromDate($data['last_period_start']);
                $end = $start + $data['usual_period'] - 1;
                $user->periods()->create([
                    'starts_on' => Day::toString($start),
                    'ends_on' => $end >= $today ? null : Day::toString($end),
                ]);
            }
        }

        $user->sendLoginLink();

        return to_route('check-email')->with('sent_to', $data['email']);
    }
}
