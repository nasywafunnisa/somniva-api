<?php

namespace App\Http\Controllers;

use App\Http\Requests\UbahPengingatRequest;
use App\Http\Resources\PengingatResource;
use App\Models\PengingatPengguna;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Pengaturan pengingat jadwal tidur milik pengguna yang sedang login. */
class PengingatController extends Controller
{
    /**
     * Pengaturan tersimpan. "data" bernilai null kalau pengguna belum pernah
     * menyimpan; aplikasi lalu memakai jadwal bawaan hasil rekomendasi.
     */
    public function tampil(Request $request): JsonResponse
    {
        $pengingat = PengingatPengguna::where('user_id', $request->user()->id)->first();

        return response()->json([
            'data' => $pengingat ? new PengingatResource($pengingat) : null,
        ]);
    }

    /** Menyimpan (atau memperbarui) pengaturan pengingat. Selalu status 200. */
    public function ubah(UbahPengingatRequest $request): JsonResponse
    {
        $data = $request->validated();

        $pengingat = PengingatPengguna::updateOrCreate(
            ['user_id' => $request->user()->id],
            [
                'tidur_menit' => $data['tidur_menit'],
                'bangun_menit' => $data['bangun_menit'],
                'wind_down_aktif' => $data['wind_down'],
                'tidur_aktif' => $data['pengingat_tidur'],
                'alarm_aktif' => $data['alarm'],
                'hari' => array_map('boolval', array_values($data['hari'])),
            ]
        );

        // Laravel otomatis memakai 201 untuk model baru; di sini dipaksa 200.
        return (new PengingatResource($pengingat))->response()->setStatusCode(200);
    }
}
