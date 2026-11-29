<?php

namespace App\Http\Controllers;

use App\Models\JurnalTidur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JurnalController extends Controller
{
    /** Semua catatan milik pengguna yang sedang login, yang terlama dulu. */
    public function daftar(Request $request): JsonResponse
    {
        $data = JurnalTidur::where('user_id', $request->user()->id)
            ->orderBy('tanggal')
            ->get()
            ->map(fn (JurnalTidur $j) => $this->ubah($j))
            ->values();

        return response()->json(['data' => $data]);
    }

    /** Simpan catatan. Kalau tanggal itu sudah ada, catatannya diperbarui. */
    public function simpan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'jam_tidur' => ['required', 'date_format:H:i'],
            'jam_bangun' => ['required', 'date_format:H:i'],
            'suasana' => ['required', 'in:Cemas,Biasa,Tenang,Semangat'],
            'stres' => ['required', 'integer', 'between:1,5'],
            'kafein' => ['required', 'integer', 'between:0,8'],
            'kafein_terakhir' => ['nullable', 'date_format:H:i'],
            'aktif' => ['required', 'boolean'],
            'gadget_menit' => ['required', 'integer', 'between:0,600'],
        ]);

        $tanggal = $data['tanggal'] ?? now()->toDateString();

        // Tidak minum kafein berarti tidak ada jam kafein terakhir.
        $kafeinTerakhir = $data['kafein'] > 0
            ? ($data['kafein_terakhir'] ?? null)
            : null;

        $jurnal = JurnalTidur::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'tanggal' => $tanggal,
            ],
            [
                'jam_tidur' => $data['jam_tidur'],
                'jam_bangun' => $data['jam_bangun'],
                'suasana' => $data['suasana'],
                'stres' => $data['stres'],
                'kafein' => $data['kafein'],
                'kafein_terakhir' => $kafeinTerakhir,
                'aktif' => $data['aktif'],
                'gadget_menit' => $data['gadget_menit'],
            ]
        );

        return response()->json(
            ['data' => $this->ubah($jurnal)],
            $jurnal->wasRecentlyCreated ? 201 : 200
        );
    }

    /** Hapus semua catatan milik pengguna (untuk tombol "Hapus riwayat"). */
    public function hapusSemua(Request $request): JsonResponse
    {
        $jumlah = JurnalTidur::where('user_id', $request->user()->id)->delete();

        return response()->json([
            'pesan' => 'Riwayat tidur dihapus.',
            'jumlah' => $jumlah,
        ]);
    }

    private function ubah(JurnalTidur $j): array
    {
        return [
            'id' => $j->id,
            'tanggal' => $j->tanggal->format('Y-m-d'),
            'jam_tidur' => substr((string) $j->jam_tidur, 0, 5),
            'jam_bangun' => substr((string) $j->jam_bangun, 0, 5),
            'suasana' => $j->suasana,
            'stres' => $j->stres,
            'kafein' => $j->kafein,
            'kafein_terakhir' => $j->kafein_terakhir
                ? substr((string) $j->kafein_terakhir, 0, 5)
                : null,
            'aktif' => $j->aktif,
            'gadget_menit' => $j->gadget_menit,
        ];
    }
}