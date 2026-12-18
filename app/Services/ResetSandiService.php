<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * Logika lupa kata sandi: membuat dan mengirim kode, memeriksa kode, dan
 * mengganti kata sandi. Kode disimpan berhash dan hanya berlaku sebentar.
 */
class ResetSandiService
{
    public const PANJANG_KODE = 6;

    private const TABEL = 'reset_sandi';

    private const MASA_BERLAKU_MENIT = 15;

    private const MAKS_PERCOBAAN = 5;

    /**
     * Membuat kode baru untuk [$email] lalu mengirimkannya lewat email.
     * Kode lama ditimpa dan hitungan percobaan disetel ulang.
     *
     * @return string|null kodenya, atau null kalau email tidak terdaftar
     */
    public function kirimKode(string $email): ?string
    {
        $user = User::where('email', $email)->first();
        if (! $user) {
            return null;
        }

        $kode = $this->buatKode();

        DB::table(self::TABEL)->updateOrInsert(
            ['email' => $user->email],
            [
                'kode_hash' => Hash::make($kode),
                'kadaluarsa_pada' => now()->addMinutes(self::MASA_BERLAKU_MENIT),
                'percobaan' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $this->kirimEmail($user, $kode);

        return $kode;
    }

    /**
     * Memastikan [$kode] benar, belum kedaluwarsa, dan percobaannya belum habis.
     * Kode yang salah menambah hitungan percobaan.
     *
     * @throws ValidationException kalau kode tidak sah
     */
    public function periksaKode(string $email, string $kode): void
    {
        $baris = DB::table(self::TABEL)->where('email', $email)->first();

        if (! $baris
            || now()->greaterThan($baris->kadaluarsa_pada)
            || $baris->percobaan >= self::MAKS_PERCOBAAN) {
            throw $this->kodeSalah();
        }

        if (! Hash::check($kode, $baris->kode_hash)) {
            DB::table(self::TABEL)->where('email', $email)->increment('percobaan');
            throw $this->kodeSalah();
        }
    }

    /**
     * Mengganti kata sandi setelah kode diperiksa, mengeluarkan semua sesi
     * lama, dan menghapus kodenya supaya tidak bisa dipakai lagi.
     *
     * @throws ValidationException kalau kode tidak sah
     */
    public function resetSandi(string $email, string $kode, string $sandiBaru): void
    {
        $this->periksaKode($email, $kode);

        $user = User::where('email', $email)->first();
        if (! $user) {
            throw $this->kodeSalah();
        }

        DB::transaction(function () use ($user, $email, $sandiBaru) {
            $user->password = $sandiBaru; // di-hash otomatis oleh model
            $user->save();

            $user->tokens()->delete();
            DB::table(self::TABEL)->where('email', $email)->delete();
        });
    }

    private function buatKode(): string
    {
        $maks = 10 ** self::PANJANG_KODE - 1;

        return str_pad((string) random_int(0, $maks), self::PANJANG_KODE, '0', STR_PAD_LEFT);
    }

    private function kirimEmail(User $user, string $kode): void
    {
        $menit = self::MASA_BERLAKU_MENIT;

        Mail::raw(
            "Kode reset kata sandi Somniva: {$kode}\nBerlaku {$menit} menit. Abaikan email ini jika bukan kamu.",
            fn ($m) => $m->to($user->email)->subject('Kode reset kata sandi Somniva')
        );
    }

    /** Satu pesan untuk semua penyebab, supaya penyerang tidak bisa membedakan. */
    private function kodeSalah(): ValidationException
    {
        return ValidationException::withMessages([
            'kode' => ['Kode salah atau sudah kedaluwarsa.'],
        ]);
    }
}
