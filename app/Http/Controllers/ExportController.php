<?php

namespace App\Http\Controllers;

use App\Cycle\CsvFile;
use App\Cycle\Day;
use App\Models\DayLog;
use App\Models\Period;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ExportController extends Controller
{
    public function show(Request $request): Response
    {
        $user = $request->user();

        $csv = CsvFile::write(
            $user->periods()->orderBy('starts_on')->get()->map(fn (Period $period) => [
                'start' => $period->toSpan()->start,
                'end' => $period->toSpan()->end,
                'note' => $period->note,
            ])->all(),
            $user->dayLogs()->orderBy('day')->get()
                ->mapWithKeys(fn (DayLog $log) => [Day::fromDate($log->day) => $log->toEntry()])->all(),
        );

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="ebb-export-'.Day::toString($user->today()).'.csv"',
        ]);
    }
}
