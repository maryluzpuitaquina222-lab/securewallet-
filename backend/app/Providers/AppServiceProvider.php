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
        // RS-08: max 5 intentos/minuto en login (por email + IP)
        RateLimiter::for('login', function (Request $request) {
            $key = strtolower((string) $request->input('email')).'|'.$request->ip();
            return Limit::perMinute(5)->by($key)->response(function () {
                return response()->json([
                    'message' => 'Demasiados intentos. Intenta de nuevo en un minuto.',
                ], 429);
            });
        });

        // RS-08: max 10 peticiones/minuto en transferencias, por usuario autenticado
        RateLimiter::for('transfers', function (Request $request) {
            $key = optional($request->user())->id ?? $request->ip();
            return Limit::perMinute(10)->by($key)->response(function () {
                return response()->json([
                    'message' => 'Demasiadas peticiones de transferencia. Intenta de nuevo en un minuto.',
                ], 429);
            });
        });

        // Registro: limite basico anti-abuso mientras se integra CAPTCHA
        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });
    }
}
