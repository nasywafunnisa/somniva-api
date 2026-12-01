<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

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
        $this->aturPembatasanPermintaan();
    }

    /**
     * Mendaftarkan pembatas percobaan untuk endpoint autentikasi.
     * Login dibatasi per email + IP (anti tebak sandi), daftar per IP (anti spam akun).
     */
    private function aturPembatasanPermintaan(): void
    {
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)->by(
            strtolower((string) $request->input('email')).'|'.$request->ip()
        ));

        RateLimiter::for('daftar', fn (Request $request) => Limit::perMinute(10)->by(
            (string) $request->ip()
        ));
    }
}
