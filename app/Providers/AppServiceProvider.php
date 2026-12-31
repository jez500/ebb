<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        TrustProxies::at(config('app.trusted_proxies'));

        RateLimiter::for('sign-in', function (Request $request) {
            $limits = [Limit::perMinute(20)->by('ip:'.$request->ip())];

            if ($request->filled('email')) {
                $limits[] = Limit::perMinute(5)->by('email:'.strtolower($request->string('email')));
            }

            return $limits;
        });
    }
}
