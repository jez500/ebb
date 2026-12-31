<?php

namespace App\Http\Controllers;

use App\Cycle\Day;
use App\Cycle\Forecast;
use App\Cycle\Insights;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InsightsController extends Controller
{
    public function show(Request $request): Response
    {
        [$forecast, $insights] = self::insights($request);
        $suggestions = $forecast->suggestions(CalendarController::earliestDay($forecast->today), $request->user()->dismissed_suggestions ?? []);

        return Inertia::render('Insights', [
            'enough' => $insights->hasEnough(),
            'cycle' => $forecast->cycle,
            'period' => $forecast->period,
            'cycle_range' => $insights->cycleRange(),
            'heavy_days' => $insights->heavyDays(),
            'cycles' => $insights->cycles(),
            'common_symptoms' => $insights->commonSymptoms(),
            'show_fertile' => $forecast->showFertile,
            'suggestion_count' => count($suggestions),
            'first_suggestion' => $suggestions === [] ? null : Day::toString($suggestions[0]->start),
        ]);
    }

    /** @return array{0: Forecast, 1: Insights} */
    public static function insights(Request $request): array
    {
        $user = $request->user();
        $forecast = $user->forecast();
        $recent = array_slice($forecast->periods, -$forecast::RECENT);
        $entries = $recent === [] ? [] : $user->entries($recent[0]->start - 3, $forecast->today);

        return [$forecast, new Insights($forecast, $entries)];
    }
}
