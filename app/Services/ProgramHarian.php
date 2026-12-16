<?php

namespace App\Services;

use App\Models\ProgramPengguna;

/**
 * Aturan program 14 hari: menentukan hari aktif dan mengelola centang tugas.
 * Dipisah dari controller supaya mudah dites dan dibaca.
 */
class ProgramHarian
{
    /** Jumlah hari dalam program. */
    public const TOTAL = 14;

    /** Program pengguna; kalau belum pernah dibuka, dimulai hari ini (Hari 1). */
    public function ambilAtauMulai(int $userId): ProgramPengguna
    {
        return ProgramPengguna::firstOrCreate(
            ['user_id' => $userId],
            ['mulai' => now()->toDateString(), 'centang' => []]
        );
    }

    /** Mulai ulang dari Hari 1 pada tanggal tertentu (default hari ini) dengan centang kosong. */
    public function mulaiUlang(int $userId, ?string $tanggal = null): ProgramPengguna
    {
        return ProgramPengguna::updateOrCreate(
            ['user_id' => $userId],
            ['mulai' => $tanggal ?? now()->toDateString(), 'centang' => []]
        );
    }

    /** Hari aktif (1..14) berdasarkan selisih tanggal mulai dengan hari ini. */
    public function hariAktif(ProgramPengguna $program): int
    {
        $selisih = (int) $program->mulai->copy()->startOfDay()
            ->diffInDays(now()->startOfDay(), false);

        return max(1, min(self::TOTAL, $selisih + 1));
    }

    /** Mencentang atau membatalkan satu tugas pada hari tertentu, lalu menyimpannya. */
    public function ubahCentang(ProgramPengguna $program, int $hari, int $tugas, bool $dicentang): ProgramPengguna
    {
        $semua = $program->centang ?? [];
        $kunci = (string) $hari;
        $set = $semua[$kunci] ?? [];

        if ($dicentang) {
            if (! in_array($tugas, $set, true)) {
                $set[] = $tugas;
            }
        } else {
            $set = array_values(array_diff($set, [$tugas]));
        }

        sort($set);

        if ($set === []) {
            unset($semua[$kunci]);
        } else {
            $semua[$kunci] = $set;
        }

        $program->centang = $semua;
        $program->save();

        return $program;
    }

    /**
     * KHUSUS DEMO: menganggap hari aktif selesai lalu maju satu hari
     * dengan menggeser tanggal mulai ke belakang.
     */
    public function majuSatuHari(ProgramPengguna $program): ProgramPengguna
    {
        $hari = $this->hariAktif($program);

        if ($hari < self::TOTAL) {
            $semua = $program->centang ?? [];
            $semua[(string) $hari] = [0, 1, 2];
            $program->centang = $semua;
            $program->mulai = $program->mulai->copy()->subDay();
            $program->save();
        }

        return $program;
    }
}
