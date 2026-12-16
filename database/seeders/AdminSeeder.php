<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Membuat (atau memperbarui) akun admin.
 *
 * Kata sandi dibaca dari `ADMIN_PASSWORD` di .env. Nilai bawaan `admin12345`
 * hanya boleh dipakai di lokal; di production seeder menolak berjalan tanpa
 * kata sandi yang diatur sendiri.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $sandi = env('ADMIN_PASSWORD');

        if (app()->environment('production') && (! is_string($sandi) || strlen($sandi) < 12)) {
            throw new RuntimeException('Atur ADMIN_PASSWORD (minimal 12 karakter) di .env sebelum membuat admin di production.');
        }

        $admin = User::firstOrNew(['email' => 'admin@somniva.id']);
        $admin->forceFill([
            'name'     => 'Admin Somniva',
            'password' => $sandi ?: 'admin12345',
            'peran'    => 'admin',
            'aktif'    => true,
        ])->save();
    }
}