<?php

namespace App\Providers;

use App\Services\Mail\SmtpConfigResolver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $helpers = app_path('Support/helpers.php');
        if (is_file($helpers)) {
            require_once $helpers;
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);

        RateLimiter::for('click-tracker', function (Request $request) {
            $max = max(1, (int) config('click-tracker.rate_limit_per_minute', 600));

            return Limit::perMinute($max)->by($request->ip() ?: 'click-tracker');
        });

        try {
            SmtpConfigResolver::apply();
        } catch (\Throwable) {
            // Never block boot when mail integration tables are unavailable.
        }
    }
}
