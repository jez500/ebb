<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function show(Request $request): Response
    {
        [$forecast, $insights] = InsightsController::insights($request);

        return Inertia::render('Report', [
            'range' => $insights->reportRange(),
            'cycle' => $forecast->cycle,
            'period' => $forecast->period,
            'cycle_range' => $insights->cycleRange(),
            'heavy_days' => $insights->heavyDays(),
            'rows' => $insights->report(),
        ]);
    }
}
