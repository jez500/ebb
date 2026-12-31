<?php

namespace App\Http\Controllers;

use App\Cycle\Day;
use App\Cycle\DayKind;
use App\Cycle\Entry;
use App\Cycle\Forecast;
use App\Cycle\Insights;
use App\Cycle\Span;
use App\Http\Controllers\Concerns\PresentsDays;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    use PresentsDays;

    /** How far the calendar goes back and forward from this month. */
    private const MONTHS_BACK = 11;

    private const MONTHS_FORWARD = 3;

    public function show(Request $request): Response
    {
        $user = $request->user();
        $today = $user->today();
        $forecast = $user->forecast($today);
        $thisMonth = Day::toDate($today)->startOfMonth();
        $earliest = self::earliestDay($today);

        $month = $this->month($request->query('month'), $thisMonth);
        $first = Day::fromDate($month);
        $last = Day::fromDate($month->endOfMonth());

        $recent = array_slice($forecast->periods, -Forecast::RECENT);
        $entries = $user->entries(min($first - 60, ($recent[0]->start ?? $first) - 3), max($last, $today));
        $typicalFlows = (new Insights($forecast, $entries))->typicalFlows();
        $notes = $user->periods()->pluck('note', 'id');

        $suggestions = $forecast->suggestions($earliest, $user->dismissed_suggestions ?? []);

        $picked = $request->query('day');
        $picked = is_string($picked) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $picked) ? Day::fromDate($picked) : $today;
        if ($picked < $first || $picked > $last) {
            $picked = $today >= $first && $today <= $last ? $today : $first;
        }

        $cells = [];
        $periods = [];
        foreach (range($first, $last) as $d) {
            $kind = $forecast->kind($d);
            $entry = $entries[$d] ?? new Entry;
            $period = $forecast->periodAt($d);
            if ($period && ! isset($periods[$period->id])) {
                $periods[$period->id] = $this->periodSheet($forecast, $period, $notes[$period->id] ?? null, $entries, $typicalFlows);
            }
            $suggestion = null;
            foreach ($suggestions as $i => $span) {
                if ($span->contains($d, $today)) {
                    $suggestion = $i;
                }
            }

            $cells[] = [
                'date' => Day::toString($d),
                'number' => $d - $first + 1,
                'kind' => $kind->value,
                'flow' => $entry->flow,
                'has_notes' => $entry->hasDetails(),
                'is_today' => $d === $today,
                'is_future' => $d > $today,
                'label' => $this->label($d, $kind, $entry, $suggestion !== null),
                'title' => $d === $today ? 'Today, '.Day::short($d) : Day::long($d),
                'log_title' => $this->logTitle($d, $today),
                'description' => $forecast->describe($d),
                'summary' => $entry->summary(),
                'entry' => $entry->toArray(),
                'period_id' => $period?->id,
                'suggestion' => $suggestion,
            ];
        }

        return Inertia::render('Calendar', [
            'title' => $month->format('F Y'),
            'lead' => $month->dayOfWeekIso - 1,
            'prev' => $month->gt($thisMonth->subMonths(self::MONTHS_BACK)) ? $month->subMonth()->format('Y-m') : null,
            'next' => $month->lt($thisMonth->addMonths(self::MONTHS_FORWARD)) ? $month->addMonth()->format('Y-m') : null,
            'is_this_month' => $month->equalTo($thisMonth),
            'today' => Day::toString($today),
            'earliest' => Day::toString($earliest),
            'picked' => Day::toString($picked),
            'adding' => $request->boolean('add'),
            'usual_period' => $forecast->period,
            'cells' => $cells,
            'periods' => (object) $periods,
            'logged' => array_map(fn (Span $s) => [
                'start' => Day::toString($s->start),
                'end' => Day::toString($s->endOr($today)),
            ], $forecast->periods),
            'suggestions' => array_map(fn (Span $s) => [
                'start' => Day::toString($s->start),
                'end' => Day::toString($s->end),
                'range' => Day::range($s->start, $s->end),
            ], $suggestions),
            'show_fertile' => $user->show_fertile,
        ]);
    }

    /** The first day the calendar shows: the start of the month eleven months back. */
    public static function earliestDay(int $today): int
    {
        return Day::fromDate(Day::toDate($today)->startOfMonth()->subMonths(self::MONTHS_BACK));
    }

    private function month(mixed $value, CarbonImmutable $thisMonth): CarbonImmutable
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}$/', $value)) {
            return $thisMonth;
        }

        $month = CarbonImmutable::createFromFormat('!Y-m', $value, 'UTC');

        return $month->lt($thisMonth->subMonths(self::MONTHS_BACK)) || $month->gt($thisMonth->addMonths(self::MONTHS_FORWARD))
            ? $thisMonth
            : $month;
    }

    private function label(int $day, DayKind $kind, Entry $entry, bool $suggested): string
    {
        $label = Day::long($day).($suggested ? ', possible past period' : '').match ($kind) {
            DayKind::Period => ', period'.($entry->flow > 0 ? ', '.Entry::FLOW[$entry->flow].' flow' : ''),
            DayKind::Predicted => ', period likely',
            DayKind::Fertile => ', fertile window',
            DayKind::Plain => '',
        };

        return $label.($entry->hasDetails() ? ', has notes' : '');
    }
}
