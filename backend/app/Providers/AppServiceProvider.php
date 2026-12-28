<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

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
        // bcrypt ignores everything past 72 bytes, hence the upper bound.
        Password::defaults(fn () => Password::min(12)->max(72));

        // A disabled account's tokens stop working on every protected route.
        Sanctum::authenticateAccessTokensUsing(
            fn (PersonalAccessToken $token, bool $isValid) => $isValid && $token->tokenable?->isActive()
        );

        RateLimiter::for('login', function (Request $request) {
            $email = $request->input('email');
            $email = is_string($email) ? Str::lower($email) : '';

            // Behind Railway's edge, ip() is the proxy and would be shared by everyone.
            // The edge puts the visitor's address in X-Real-IP. Elsewhere the
            // header is client-controlled, so it is ignored.
            $ip = $request->ip();
            $realIp = $request->header('X-Real-IP');

            if (config('app.trust_real_ip_header') && filter_var($realIp, FILTER_VALIDATE_IP)) {
                $ip = $realIp;
            }

            return [
                Limit::perMinute(5)->by($email.'|'.$ip),
                Limit::perMinute(20)->by($ip),
            ];
        });
    }
}
