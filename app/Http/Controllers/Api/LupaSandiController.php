<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CekKodeRequest;
use App\Http\Requests\KirimKodeRequest;
use App\Http\Requests\ResetSandiRequest;
use App\Services\ResetSandiService;
use Illuminate\Http\JsonResponse;

/** Alur lupa kata sandi: kirim kode, cek kode, lalu reset. */
class LupaSandiController extends Controller
{
    public function __construct(private readonly ResetSandiService $layanan) {}

    public function kirimKode(KirimKodeRequest $request): JsonResponse
    {
        $kode = $this->layanan->kirimKode($request->validated('email'));

        // Jawaban selalu sama, supaya orang tidak bisa menebak email yang terdaftar.
        $respons = ['pesan' => 'Jika email terdaftar, kode 6 digit sudah dikirim.'];

        // Khusus pengembangan: kode ikut ditampilkan agar mudah dites.
        if ($kode !== null && app()->environment('local')) {
            $respons['kode_uji'] = $kode;
        }

        return response()->json($respons);
    }

    public function cekKode(CekKodeRequest $request): JsonResponse
    {
        $this->layanan->periksaKode(
            $request->validated('email'),
            $request->validated('kode'),
        );

        return response()->json(['pesan' => 'Kode benar.']);
    }

    public function reset(ResetSandiRequest $request): JsonResponse
    {
        $this->layanan->resetSandi(
            $request->validated('email'),
            $request->validated('kode'),
            $request->validated('password'),
        );

        return response()->json(['pesan' => 'Kata sandi berhasil diubah. Silakan masuk.']);
    }
}
