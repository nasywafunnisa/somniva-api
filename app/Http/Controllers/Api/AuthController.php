<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\DaftarRequest;
use App\Http\Requests\Auth\MasukRequest;
use App\Http\Resources\PenggunaResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** Daftar, masuk, keluar, dan data diri pengguna (token Sanctum). */
class AuthController extends Controller
{
    /** Membuat akun baru lalu langsung memberi token (201). */
    public function daftar(DaftarRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::create([
            'name' => $data['nama'],
            'email' => $data['email'],
            'password' => $data['password'], // di-hash otomatis oleh model
            'target_tidur_jam' => $data['target_tidur_jam'] ?? 8,
        ]);

        return $this->responsToken($user, 201);
    }

    /**
     * Memeriksa email dan sandi. Pesan galat sengaja sama untuk email yang
     * tidak terdaftar maupun sandi salah, supaya akun tidak bisa ditebak.
     */
    public function masuk(MasukRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau kata sandi belum cocok.'],
            ]);
        }

        // Akun yang dinonaktifkan admin tidak boleh masuk.
        if (! $user->aktif) {
            throw ValidationException::withMessages([
                'email' => ['Akun ini dinonaktifkan. Hubungi admin.'],
            ]);
        }

        return $this->responsToken($user);
    }

    /** Mencabut token yang sedang dipakai (hanya perangkat ini). */
    public function keluar(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['pesan' => 'Berhasil keluar.']);
    }

    /** Data pengguna yang sedang login; dipakai aplikasi untuk memulihkan sesi. */
    public function saya(Request $request): JsonResponse
    {
        return response()->json([
            'pengguna' => new PenggunaResource($request->user()),
        ]);
    }

    /** Membuat token baru dan membungkusnya bersama data pengguna. */
    private function responsToken(User $user, int $status = 200): JsonResponse
    {
        return response()->json([
            'token' => $user->createToken('somniva')->plainTextToken,
            'pengguna' => new PenggunaResource($user),
        ], $status);
    }
}
