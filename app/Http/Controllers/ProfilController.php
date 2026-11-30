<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProfilController extends Controller
{
    /** Ubah nama, email, target tidur, dan jam bangun. */
    public function ubah(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => [
                'required', 'email', 'max:150',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'target_tidur_jam' => ['required', 'integer', 'between:4,12'],
            'jam_bangun' => ['required', 'date_format:H:i'],
        ]);

        $user->forceFill([
    'name' => $data['nama'],
    'email' => $data['email'],
    'target_tidur_jam' => $data['target_tidur_jam'],
    'jam_bangun' => $data['jam_bangun'],
])->save();

        return response()->json([
            'pengguna' => $this->ubahJson($user->fresh()),
        ]);
    }

    /** Ambil 3 izin privasi. */
    public function izin(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->izinJson($request->user())]);
    }

    /** Ubah izin privasi. Boleh mengirim sebagian saja. */
    public function ubahIzin(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'simpan_riwayat' => ['sometimes', 'boolean'],
            'analisis_korelasi' => ['sometimes', 'boolean'],
            'rekomendasi_pribadi' => ['sometimes', 'boolean'],
        ]);

        if ($data !== []) {
            $user->forceFill($data)->save();
        }

        return response()->json(['data' => $this->izinJson($user->fresh())]);
    }

    /** Hapus akun beserta semua datanya (jurnal ikut terhapus). */
    public function hapusAkun(Request $request): JsonResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->delete();
        });

        return response()->json([
            'pesan' => 'Akun dan semua datanya sudah dihapus.',
        ]);
    }

    private function ubahJson($user): array
    {
        return [
            'id' => $user->id,
            'nama' => $user->name,
            'email' => $user->email,
            'peran' => $user->peran ?? null,
            'target_tidur_jam' => $user->target_tidur_jam,
            'jam_bangun' => $user->jam_bangun
                ? substr((string) $user->jam_bangun, 0, 5)
                : null,
        ];
    }

    private function izinJson($user): array
    {
        return [
            'simpan_riwayat' => (bool) $user->simpan_riwayat,
            'analisis_korelasi' => (bool) $user->analisis_korelasi,
            'rekomendasi_pribadi' => (bool) $user->rekomendasi_pribadi,
        ];
    }
}