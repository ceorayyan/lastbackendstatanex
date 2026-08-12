<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        // Throttles queued mail (e.g. bulk import welcome emails) so we never send
        // faster than the SMTP provider's rate limit allows. Tune via MAIL_QUEUE_RATE_PER_MINUTE
        // to match your mailbox's actual sending limit (check your host's mail settings).
        RateLimiter::for('bulk-emails', function () {
            return Limit::perMinute((int) env('MAIL_QUEUE_RATE_PER_MINUTE', 15));
        });
    }
}
