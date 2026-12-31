<?php

namespace App\Http\Middleware;

use App\Cycle\Entry;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'vocab' => Inertia::once(fn () => [
                'flow' => Entry::FLOW,
                'flow_hints' => [
                    'Tap the level that fits best.',
                    'A few marks. A liner is enough.',
                    'Changing a few times a day.',
                    'Changing every 3 to 4 hours.',
                    'Changing every 1 to 2 hours.',
                    'Soaking through in under an hour. If that goes on for more than 2 hours, contact a doctor.',
                ],
                'pain' => Entry::PAIN,
                'symptoms' => Entry::SYMPTOMS,
                'moods' => Entry::MOODS,
                'period_flow' => Entry::PERIOD_FLOW,
            ]),
        ];
    }
}
