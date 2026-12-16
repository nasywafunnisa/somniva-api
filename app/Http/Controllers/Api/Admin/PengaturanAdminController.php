<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\CatatanPengaturan;
use App\Models\Pengaturan;
use Illuminate\Http\Request;

class PengaturanAdminController extends Controller
{
    /** [teks saat dinyalakan, teks saat dimatikan] */
    private const LABEL = [
        'pendaftaran_buka' => ['Pendaftaran dibuka', 'Pendaftaran ditutup'],
        'notifikasi_email' => ['Notifikasi email dinyalakan', 'Notifikasi email dimatikan'],
        'pemeliharaan'     => ['Mode pemeliharaan diaktifkan', 'Mode pemeliharaan dimatikan'],
    ];

    private function bentuk(): array
    {
        $catatan = [];
        foreach (CatatanPengaturan::query()->latest('id')->limit(20)->get() as $c) {
            /** @var CatatanPengaturan $c */
            $catatan[] = [
                'teks'  => $c->teks,
                'admin' => $c->admin,
                'waktu' => $c->created_at->toIso8601String(),
            ];
        }

        return Pengaturan::semua() + ['catatan' => $catatan];
    }

    public function index()
    {
        return $this->bentuk();
    }

    public function update(Request $r)
    {
        $data = $r->validate([
            'pendaftaran_buka' => ['sometimes', 'boolean'],
            'notifikasi_email' => ['sometimes', 'boolean'],
            'pemeliharaan'     => ['sometimes', 'boolean'],
        ]);

        $sekarang = Pengaturan::semua();
        foreach ($data as $kunci => $nilai) {
            $nilai = (bool) $nilai;
            if ($nilai === $sekarang[$kunci]) {
                continue; // tidak berubah, tidak perlu dicatat
            }
            Pengaturan::atur($kunci, $nilai);
            CatatanPengaturan::create([
                'teks'  => self::LABEL[$kunci][$nilai ? 0 : 1],
                'admin' => $r->user()->name,
            ]);
        }

        return $this->bentuk();
    }
}