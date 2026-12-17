<?php

namespace App\Http\Middleware;

use App\Models\Pengaturan;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/** Menolak pendaftaran akun baru selama admin menutup pendaftaran. */
class PastikanPendaftaranBuka
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Pengaturan::aktif('pendaftaran_buka')) {
            throw ValidationException::withMessages([
                'email' => ['Pendaftaran akun baru sedang ditutup.'],
            ]);
        }

        return $next($request);
    }
}
