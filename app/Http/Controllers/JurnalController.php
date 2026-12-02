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
     *
     * Bila izin "Simpan riwayat tidur" dimatikan, catatan tetap divalidasi dan
     * dikembalikan (supaya skor bisa dihitung), tetapi TIDAK disimpan ke database.
     * Jawaban memuat "tersimpan" true/false agar aplikasi bisa memberi tahu pengguna.
     */
    public function simpan(SimpanJurnalRequest $request): JsonResponse
    {
        $user = $request->user();
        $kunci = ['user_id' => $user->id, 'tanggal' => $request->tanggalCatatan()];

        if (! ($user->simpan_riwayat ?? true)) {
            $sementara = new JurnalTidur($kunci + $request->isianCatatan());

            return (new JurnalTidurResource($sementara))
                ->additional(['tersimpan' => false])
                ->response();
        }

        $jurnal = JurnalTidur::updateOrCreate($kunci, $request->isianCatatan());

        return (new JurnalTidurResource($jurnal))
            ->additional(['tersimpan' => true])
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