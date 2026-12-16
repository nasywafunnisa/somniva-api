<?php

namespace Tests\Feature\Admin;

use App\Models\Artikel;
use App\Models\Program;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;

/** Uji keamanan: hak akses, token, pembatasan percobaan login, dan isian yang tidak boleh diubah. */
class KeamananAdminTest extends AdminTestCase
{
    /** @return array<string, array{0: string, 1: string}> */
    public static function rutAdmin(): array
    {
        return [
            'statistik'         => ['GET', '/api/admin/statistik'],
            'pengaturan baca'   => ['GET', '/api/admin/pengaturan'],
            'pengaturan ubah'   => ['PATCH', '/api/admin/pengaturan'],
            'pengguna daftar'   => ['GET', '/api/admin/pengguna'],
            'pengguna status'   => ['PATCH', '/api/admin/pengguna/1/status'],
            'artikel daftar'    => ['GET', '/api/admin/artikel'],
            'artikel buat'      => ['POST', '/api/admin/artikel'],
            'artikel impor'     => ['POST', '/api/admin/artikel/impor'],
            'artikel ubah'      => ['PUT', '/api/admin/artikel/1'],
            'artikel hapus'     => ['DELETE', '/api/admin/artikel/1'],
            'program daftar'    => ['GET', '/api/admin/program'],
            'program buat'      => ['POST', '/api/admin/program'],
            'program ubah'      => ['PATCH', '/api/admin/program/1'],
            'program hapus'     => ['DELETE', '/api/admin/program/1'],
            'tugas tambah'      => ['POST', '/api/admin/program/1/tugas'],
            'tugas ubah'        => ['PUT', '/api/admin/program/1/tugas/1'],
            'tugas hapus'       => ['DELETE', '/api/admin/program/1/tugas/1'],
        ];
    }

    #[DataProvider('rutAdmin')]
    public function test_tanpa_token_ditolak_401(string $metode, string $url): void
    {
        $this->json($metode, $url)->assertUnauthorized();
    }

    #[DataProvider('rutAdmin')]
    public function test_pengguna_biasa_ditolak_403(string $metode, string $url): void
    {
        $this->sebagaiPengguna();

        $this->json($metode, $url)->assertForbidden();
    }

    #[DataProvider('rutAdmin')]
    public function test_admin_nonaktif_ditolak_403(string $metode, string $url): void
    {
        $admin = $this->buatAkun('admin', ['aktif' => false]);
        Sanctum::actingAs($admin, ['*']);

        $this->json($metode, $url)->assertForbidden();
    }

    public function test_token_admin_kedaluwarsa_8_jam_dan_token_pengguna_tidak(): void
    {
        $admin = $this->buatAkun('admin');
        $biasa = $this->buatAkun('pengguna');

        $this->postJson('/api/login', ['email' => $admin->email, 'password' => 'rahasia12345'])->assertOk();
        $this->postJson('/api/login', ['email' => $biasa->email, 'password' => 'rahasia12345'])->assertOk();

        $tokenAdmin = $admin->tokens()->first();
        $tokenBiasa = $biasa->tokens()->first();

        $this->assertNotNull($tokenAdmin->expires_at);
        $this->assertEqualsWithDelta(8 * 3600, now()->diffInSeconds($tokenAdmin->expires_at, false), 120);
        $this->assertNull($tokenBiasa->expires_at);
    }

    public function test_login_dibatasi_setelah_10_percobaan(): void
    {
        $akun = $this->buatAkun('admin');

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/login', ['email' => $akun->email, 'password' => 'salah'])->assertStatus(422);
        }

        $this->postJson('/api/login', ['email' => $akun->email, 'password' => 'rahasia12345'])
            ->assertStatus(429);
    }

    public function test_kata_sandi_tersimpan_ter_hash_dan_tidak_pernah_dikirim_balik(): void
    {
        $pengguna = $this->buatAkun('pengguna');
        $this->assertTrue(Hash::check('rahasia12345', $pengguna->fresh()->password));

        $this->sebagaiAdmin();
        $isi = $this->getJson('/api/admin/pengguna')->assertOk()->getContent();

        $this->assertStringNotContainsString('password', $isi);
        $this->assertStringNotContainsString('remember_token', $isi);
    }

    public function test_kolom_terlindungi_tidak_bisa_diisi_dari_permintaan(): void
    {
        $this->sebagaiAdmin();

        $a = $this->postJson('/api/admin/artikel', [
            'judul' => 'Judul uji coba', 'kategori' => 'Kamar', 'isi' => 'Isi uji coba yang cukup',
            'terbit' => true, 'dibaca' => 99999,
        ])->assertCreated();
        $this->assertSame(0, Artikel::find($a->json('id'))->dibaca);

        $p = $this->postJson('/api/admin/program', ['nama' => 'Program uji', 'peserta' => 5000, 'status' => 'aktif'])
            ->assertCreated();
        $this->assertSame(0, Program::find($p->json('id'))->peserta);
        $this->assertSame('draf', Program::find($p->json('id'))->status);
    }
}
