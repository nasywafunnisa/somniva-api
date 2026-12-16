<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;

/** Status aplikasi yang boleh dibaca siapa saja (tanpa token). */
class StatusController extends Controller
{
    public function __invoke()
    {
        $p = Pengaturan::semua();

        return [
            'pemeliharaan'     => $p['pemeliharaan'],
            'pendaftaran_buka' => $p['pendaftaran_buka'],
        ];
    }
}