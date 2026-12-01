<?php

namespace App\Providers;

use App\Support\AuditLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        Password::defaults(fn () => app()->isProduction()
            ? Password::min(10)->letters()->mixedCase()->numbers()->uncompromised()
            : Password::min(8));

        if (config('security.force_https')) {
            URL::forceScheme('https');
        }

        RateLimiter::for('web', function (Request $request) {
            return Limit::perMinute(240)->by($request->user()?->id ?: $request->ip());
        });

        Event::listen(Login::class, fn (Login $event) => AuditLogger::event('auth.login', $event->user->getAuthIdentifier(), [
            'email' => $event->user->email,
            'channel' => 'web',
        ]));

        Event::listen(Failed::class, fn (Failed $event) => AuditLogger::event('auth.failed', $event->user?->getAuthIdentifier(), [
            'email' => $event->credentials['email'] ?? null,
            'channel' => 'web',
        ]));

        Event::listen(Logout::class, fn (Logout $event) => AuditLogger::event('auth.logout', $event->user?->getAuthIdentifier(), [
            'email' => $event->user?->email,
            'channel' => 'web',
        ]));

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('external', function (Request $request) {
            return Limit::perMinute(30)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('auth', function (Request $request) {
            return Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip());
        });
    }
}
