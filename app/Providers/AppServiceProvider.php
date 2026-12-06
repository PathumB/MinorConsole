<?php

namespace App\Providers;

use App\Contracts\MinerGateway;
use App\Gateways\LogMinerGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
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
        $this->app->bind(MinerGateway::class, LogMinerGateway::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        // Pool changes: 10 per minute per user+IP (not just per IP, which a shared NAT would blur).
        RateLimiter::for('pool-update', fn (Request $request) => Limit::perMinute(10)
            ->by(($request->user()?->id ?? 'guest').'|'.$request->ip()));
    }
}
