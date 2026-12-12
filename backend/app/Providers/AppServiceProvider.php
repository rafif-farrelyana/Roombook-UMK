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
        // 1. Rate Limiter untuk Login: Maksimal 5 percobaan per menit berbasis kunci gabungan email + IP
        RateLimiter::for('login', function (Request $request) {
            $email = (string) $request->input('email');
            $throttleKey = strtolower(trim($email)).'|'.$request->ip();

            return Limit::perMinute(5)
                ->by($throttleKey)
                ->response(function (Request $request, array $headers) {
                    $retryAfter = $headers['Retry-After'] ?? 60;
                    return response()->json([
                        'success' => false,
                        'message' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$retryAfter} detik.",
                    ], 429, $headers);
                });
        });

        // 2. Rate Limiter untuk Register: Maksimal 10 percobaan registrasi per menit per IP
        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(10)
                ->by($request->ip())
                ->response(function (Request $request, array $headers) {
                    $retryAfter = $headers['Retry-After'] ?? 60;
                    return response()->json([
                        'success' => false,
                        'message' => "Terlalu banyak permintaan registrasi. Silakan coba lagi dalam {$retryAfter} detik.",
                    ], 429, $headers);
                });
        });
    }
}
