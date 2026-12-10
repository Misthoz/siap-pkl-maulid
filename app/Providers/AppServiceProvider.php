<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        Carbon::setLocale('id');

        $trustedProxies = config('app.trusted_proxies');
        if (is_string($trustedProxies) && trim($trustedProxies) !== '') {
            $proxies = trim($trustedProxies) === '*'
                ? '*'
                : array_values(array_filter(array_map('trim', explode(',', $trustedProxies))));

            if ($proxies !== []) {
                TrustProxies::at($proxies);
            }
        }

        RateLimiter::for('oauth-google', function (Request $request) {
            return Limit::perMinute(20)->by($request->ip());
        });

        RateLimiter::for('pengajuan-submit', function (Request $request) {
            return [
                Limit::perMinute(6)->by('user:'.($request->user()?->id ?? 'guest')),
                Limit::perMinute(20)->by('ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('berkas-download', function (Request $request) {
            return [
                Limit::perMinute(60)->by('user:'.($request->user()?->id ?? 'guest')),
                Limit::perMinute(90)->by('ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('admin-password', function (Request $request) {
            return [
                Limit::perMinute(10)->by('user:'.($request->user()?->id ?? 'guest')),
                Limit::perMinute(20)->by('ip:'.$request->ip()),
            ];
        });
    }
}
