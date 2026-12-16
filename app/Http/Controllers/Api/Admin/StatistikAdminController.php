<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Artikel;
use App\Models\Program;
use App\Models\User;

class StatistikAdminController extends Controller
{
    public function index()
    {
        $pengguna = User::where('peran', 'pengguna');
        $batasAktif = now()->subDays(7);

        // Pendaftar 7 hari terakhir (hari ini di ujung), hari kosong = 0.
        $mulai = now()->subDays(6)->startOfDay();
        $perHari = User::where('peran', 'pengguna')
            ->where('created_at', '>=', $mulai)
            ->get(['created_at'])
            ->countBy(fn ($u) => $u->created_at->toDateString());

        $pendaftar = [];
        for ($i = 0; $i < 7; $i++) {
            $tanggal = $mulai->copy()->addDays($i)->toDateString();
            $pendaftar[] = ['tanggal' => $tanggal, 'jumlah' => (int) ($perHari[$tanggal] ?? 0)];
        }

        $terbanyak = Program::where('peserta', '>', 0)->orderByDesc('peserta')->first();

        return [
            'total_pengguna'          => (clone $pengguna)->count(),
            'pengguna_baru_bulan_ini' => (clone $pengguna)->where('created_at', '>=', now()->startOfMonth())->count(),
            // Aktif = punya sesi (token) yang dibuat atau dipakai dalam 7 hari.
            'aktif_7_hari'            => (clone $pengguna)->whereHas('tokens', fn ($t) => $t
                ->where('last_used_at', '>=', $batasAktif)
                ->orWhere('created_at', '>=', $batasAktif))->count(),
            'artikel_terbit'          => Artikel::where('terbit', true)->count(),
            'artikel_draf'            => Artikel::where('terbit', false)->count(),
            'peserta_program'         => (int) Program::sum('peserta'),
            'program_terbanyak'       => $terbanyak?->nama,
            'pendaftar_7_hari'        => $pendaftar,
            'artikel_populer'         => Artikel::where('terbit', true)
                ->orderByDesc('dibaca')->limit(3)->get()
                ->map(fn ($a) => [
                    'judul'    => $a->judul,
                    'kategori' => $a->kategori,
                    'dibaca'   => (int) $a->dibaca,
                ])->values(),
        ];
    }
}