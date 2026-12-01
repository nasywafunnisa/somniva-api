<?php

namespace App\Http\Controllers;

use App\Http\Requests\CentangProgramRequest;
use App\Http\Requests\MulaiProgramRequest;
use App\Http\Resources\ProgramResource;
use App\Services\ProgramHarian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Program tidur 14 hari milik pengguna yang sedang login. */
class ProgramController extends Controller
{
    public function __construct(private readonly ProgramHarian $program)
    {
    }

    /** Status program. Kalau belum pernah dibuka, dimulai hari ini (Hari 1). */
    public function tampil(Request $request): JsonResponse
    {
        $program = $this->program->ambilAtauMulai($request->user()->id);

        return $this->respons($program);
    }

    /** Mulai ulang dari Hari 1 dengan centang kosong. */
    public function mulaiUlang(MulaiProgramRequest $request): JsonResponse
    {
        $program = $this->program->mulaiUlang(
            $request->user()->id,
            $request->validated('tanggal')
        );

        return $this->respons($program);
    }

    /** Mencentang atau membatalkan satu tugas. Hanya tugas hari ini yang boleh. */
    public function centang(CentangProgramRequest $request): JsonResponse
    {
        $data = $request->validated();
        $program = $this->program->ambilAtauMulai($request->user()->id);

        if ((int) $data['hari'] !== $this->program->hariAktif($program)) {
            return response()->json([
                'message' => 'Hanya tugas hari ini yang bisa dicentang.',
            ], 422);
        }

        $program = $this->program->ubahCentang(
            $program,
            (int) $data['hari'],
            (int) $data['tugas'],
            (bool) $data['dicentang']
        );

        return $this->respons($program);
    }

    /** KHUSUS DEMO (hanya APP_ENV=local): maju satu hari. Di lingkungan lain 404. */
    public function majuDemo(Request $request): JsonResponse
    {
        abort_unless(app()->environment('local'), 404);

        $program = $this->program->ambilAtauMulai($request->user()->id);

        return $this->respons($this->program->majuSatuHari($program));
    }

        /**
     * Membungkus status program menjadi {"data": ...}. Status dipaksa 200,
     * karena Laravel otomatis memakai 201 untuk model yang baru dibuat.
     */
    private function respons($program): JsonResponse
    {
        return (new ProgramResource($program))
            ->response()
            ->setStatusCode(200);
    }
}