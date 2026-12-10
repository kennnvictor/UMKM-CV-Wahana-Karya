<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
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
        RateLimiter::for('chatbot', function (Request $request): Limit {
            $perMinute = max(1, (int) config('services.catalog_iq_ai.rate_limit', 10));

            return Limit::perMinute($perMinute)->by($request->ip() ?: 'unknown');
        });

        RateLimiter::for('auth-login', function (Request $request): Limit {
            $email = $request->input('email');
            $normalizedEmail = is_string($email) ? mb_strtolower(trim($email)) : 'invalid';
            $identity = $normalizedEmail.'|'.($request->ip() ?: 'unknown');
            $perMinute = max(1, (int) config('services.auth.login_rate_limit', 5));

            return Limit::perMinute($perMinute)->by(hash('sha256', $identity));
        });

        RateLimiter::for('auth-login-ip', function (Request $request): Limit {
            $perMinute = max(1, (int) config('services.auth.login_ip_rate_limit', 30));

            return Limit::perMinute($perMinute)->by('auth-login|'.($request->ip() ?: 'unknown'));
        });
    }
}
