<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Memastikan setiap rute privat menolak permintaan tanpa token (401). */
class AksesPrivatTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('rutePrivat')]
    public function test_rute_privat_menolak_permintaan_tanpa_token(string $metode, string $alamat): void
    {
        $this->json($metode, $alamat)->assertUnauthorized();
    }

    /** Daftar semua rute di dalam grup auth:sanctum (routes/api.php). */
    public static function rutePrivat(): array
    {
        return [
            'me' => ['GET', '/api/me'],
            'logout' => ['POST', '/api/logout'],
            'jurnal daftar' => ['GET', '/api/jurnal'],
            'jurnal simpan' => ['POST', '/api/jurnal'],
            'jurnal hapus' => ['DELETE', '/api/jurnal'],
            'profil ubah' => ['PUT', '/api/profil'],
            'privasi lihat' => ['GET', '/api/privasi'],
            'privasi ubah' => ['PUT', '/api/privasi'],
            'akun hapus' => ['DELETE', '/api/akun'],
            'program tampil' => ['GET', '/api/program'],
            'program mulai' => ['POST', '/api/program/mulai'],
            'program centang' => ['PUT', '/api/program/centang'],
            'program maju demo' => ['POST', '/api/program/maju-demo'],
            'pengingat lihat' => ['GET', '/api/pengingat'],
            'pengingat simpan' => ['PUT', '/api/pengingat'],
        ];
    }
}
