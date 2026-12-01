<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanJurnalRequest;
use App\Http\Resources\JurnalTidurResource;
use App\Models\JurnalTidur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Jurnal tidur milik pengguna yang sedang login. */
class JurnalController extends Controller
{
    /** Semua catatan milik pengguna, yang terlama dulu. */
    public function daftar(Request $request): JsonResponse
    {
        $catatan = JurnalTidur::where('user_id', $request->user()->id)
            ->orderBy('tanggal')
            ->get();

        return JurnalTidurResource::collection($catatan)->response();
    }

    /**
     * Menyimpan catatan. Kalau tanggal itu sudah ada, catatannya diperbarui
     * (satu catatan per pengguna per hari). 201 bila baru, 200 bila diperbarui.
     */
    public function simpan(SimpanJurnalRequest $request): JsonResponse
    {
        $jurnal = JurnalTidur::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'tanggal' => $request->tanggalCatatan(),
            ],
            $request->isianCatatan()
        );

        return (new JurnalTidurResource($jurnal))
            ->response()
            ->setStatusCode($jurnal->wasRecentlyCreated ? 201 : 200);
    }

    /** Menghapus semua catatan milik pengguna (tombol "Hapus riwayat"). */
    public function hapusSemua(Request $request): JsonResponse
    {
        $jumlah = JurnalTidur::where('user_id', $request->user()->id)->delete();

        return response()->json([
            'pesan' => 'Riwayat tidur dihapus.',
            'jumlah' => $jumlah,
        ]);
    }
}