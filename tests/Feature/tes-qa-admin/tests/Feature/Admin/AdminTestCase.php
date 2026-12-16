<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Dasar semua tes modul admin: database bersih tiap tes dan pembuat akun uji. */
abstract class AdminTestCase extends TestCase
{
    use RefreshDatabase;

    protected function buatAkun(string $peran = 'pengguna', array $lain = []): User
    {
        static $urut = 0;
        $urut++;

        $user = new User();
        $user->forceFill(array_merge([
            'name'     => "Akun {$peran} {$urut}",
            'email'    => "{$peran}{$urut}@tes.id",
            'password' => 'rahasia12345',
            'peran'    => $peran,
            'aktif'    => true,
        ], $lain))->save();

        return $user;
    }

    protected function sebagaiAdmin(): User
    {
        $admin = $this->buatAkun('admin');
        Sanctum::actingAs($admin, ['*']);

        return $admin;
    }

    protected function sebagaiPengguna(): User
    {
        $user = $this->buatAkun('pengguna');
        Sanctum::actingAs($user, ['*']);

        return $user;
    }
}
