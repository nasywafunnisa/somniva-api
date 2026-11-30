<?php

namespace App\Http\Controllers;

use App\Models\ProgramPengguna;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProgramController extends Controller
{
    private const TOTAL = 14;

    /** Status program. Kalau belum pernah dibuka, dimulai hari ini (Hari 1). */
    public function tampil(Request $request): JsonResponse
    {
        $p = $this->ambilAtauMulai($request->user()->id);

        return response()->json(['data' => $this->ubah($p)]);
    }

    /** Mulai ulang dari Hari 1 dengan centang kosong. */
    public function mulaiUlang(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $p = ProgramPengguna::updateOrCreate(
            ['user_id' => $request->user()->id],
            [
                'mulai' => $data['tanggal'] ?? now()->toDateString(),
                'centang' => [],
            ]
        );

        return response()->json(['data' => $this->ubah($p)]);
    }

    /** Centang atau batalkan satu tugas. Hanya tugas hari ini. */
    public function centang(Request $request): JsonResponse
    {
        $data = $request->validate([
            'hari' => ['required', 'integer', 'between:1,14'],
            'tugas' => ['required', 'integer', 'between:0,2'],
            'dicentang' => ['required', 'boolean'],
        ]);

        $hari = (int) $data['hari'];
        $tugas = (int) $data['tugas'];
        $p = $this->ambilAtauMulai($request->user()->id);

        if ($hari !== $this->hariAktif($p)) {
            return response()->json([
                'message' => 'Hanya tugas hari ini yang bisa dicentang.',
            ], 422);
        }

        $semua = $p->centang ?? [];
        $kunci = (string) $hari;
        $set = $semua[$kunci] ?? [];

        if ($data['dicentang']) {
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

        $p->centang = $semua;
        $p->save();

        return response()->json(['data' => $this->ubah($p)]);
    }

    /** KHUSUS DEMO (server lokal): maju satu hari, hari ini dianggap selesai. */
    public function majuDemo(Request $request): JsonResponse
    {
        abort_unless(app()->environment('local'), 404);

        $p = $this->ambilAtauMulai($request->user()->id);
        $hari = $this->hariAktif($p);

        if ($hari < self::TOTAL) {
            $semua = $p->centang ?? [];
            $semua[(string) $hari] = [0, 1, 2];
            $p->centang = $semua;
            $p->mulai = $p->mulai->copy()->subDay();
            $p->save();
        }

        return response()->json(['data' => $this->ubah($p)]);
    }

    private function ambilAtauMulai(int $userId): ProgramPengguna
    {
        return ProgramPengguna::firstOrCreate(
            ['user_id' => $userId],
            ['mulai' => now()->toDateString(), 'centang' => []]
        );
    }

    private function hariAktif(ProgramPengguna $p): int
    {
        $selisih = (int) $p->mulai->copy()->startOfDay()
            ->diffInDays(now()->startOfDay(), false);

        return max(1, min(self::TOTAL, $selisih + 1));
    }

    private function ubah(ProgramPengguna $p): array
    {
        return [
            'mulai' => $p->mulai->format('Y-m-d'),
            'hari_aktif' => $this->hariAktif($p),
            'total' => self::TOTAL,
            'centang' => (object) ($p->centang ?? []),
        ];
    }
}