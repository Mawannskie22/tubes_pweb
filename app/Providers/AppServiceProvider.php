<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        // [FITUR: LOGIN] Batas percobaan masuk dihitung per kombinasi identitas dan IP.
        RateLimiter::for('login', function (Request $request): Limit {
            $email = $request->input('email');
            $identifier = is_string($email) ? Str::lower($email) : '';

            return Limit::perMinute(5)->by($identifier.'|'.$request->ip());
        });

        RateLimiter::for('recovery', function (Request $request): Limit {
            $email = $request->input('email');
            $identifier = is_string($email) ? Str::lower($email) : '';

            return Limit::perMinute(3)->by($identifier.'|'.$request->ip());
        });

        RateLimiter::for('help', fn (Request $request): Limit => Limit::perMinute(3)->by((string) ($request->user()?->id ?? $request->ip())));
    }
}
