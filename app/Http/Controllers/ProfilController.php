<?php

namespace App\Http\Controllers;

use App\Http\Requests\GantiSandiRequest;
use App\Http\Requests\HapusAkunRequest;
use App\Http\Requests\UbahIzinRequest;
use App\Http\Requests\UbahProfilRequest;
use App\Http\Resources\PenggunaResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

/** Profil pengguna, izin privasi, dan penghapusan akun. */
class ProfilController extends Controller
{
    /** Mengubah nama, email, target tidur, dan jam bangun. */
    public function ubah(UbahProfilRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        // forceFill dipakai hanya dengan daftar field eksplisit di bawah,
        // sehingga kolom sensitif seperti "peran" tidak bisa ikut berubah.
        $user->forceFill([
            'name' => $data['nama'],
            'email' => $data['email'],
            'target_tidur_jam' => $data['target_tidur_jam'],
            'jam_bangun' => $data['jam_bangun'],
        ])->save();

        return response()->json([
            'pengguna' => new PenggunaResource($user->fresh()),
        ]);
    }

    /** Mengambil tiga izin privasi milik pengguna. */
    public function izin(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->bentukIzin($request->user())]);
    }

    /** Mengubah izin privasi; field yang tidak dikirim dibiarkan seperti semula. */
    public function ubahIzin(UbahIzinRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        if ($data !== []) {
            $user->forceFill($data)->save();
        }

        return response()->json(['data' => $this->bentukIzin($user->fresh())]);
    }

    /**
     * Mengganti kata sandi. Sandi lama sudah dicek di GantiSandiRequest.
     * Token di perangkat lain dicabut supaya sesi lama (mungkin dipegang orang
     * lain) tidak tetap berlaku; token yang sedang dipakai dipertahankan.
     */
    public function gantiSandi(GantiSandiRequest $request): JsonResponse
    {
        $user = $request->user();
        $sekarang = $user->currentAccessToken();

        DB::transaction(function () use ($user, $request, $sekarang) {
            // Cast "hashed" di model User yang melakukan hashing.
            $user->forceFill(['password' => $request->validated()['password_baru']])->save();

            $user->tokens()
                ->when(
                    $sekarang instanceof PersonalAccessToken,
                    fn ($q) => $q->where('id', '!=', $sekarang->id)
                )
                ->delete();
        });

        return response()->json(['pesan' => 'Kata sandi sudah diganti.']);
    }

    /**
     * Menghapus akun beserta semua datanya (jurnal ikut terhapus lewat relasi
     * database). Token dicabut dalam satu transaksi supaya tidak ada sisa sesi.
     */
    public function hapusAkun(HapusAkunRequest $request): JsonResponse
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

    /** Bentuk izin privasi untuk respons API. */
    private function bentukIzin(User $user): array
    {
        return [
            'simpan_riwayat' => (bool) $user->simpan_riwayat,
            'analisis_korelasi' => (bool) $user->analisis_korelasi,
            'rekomendasi_pribadi' => (bool) $user->rekomendasi_pribadi,
        ];
    }
}
