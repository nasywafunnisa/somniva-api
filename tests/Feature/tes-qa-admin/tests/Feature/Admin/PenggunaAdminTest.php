<?php

namespace Tests\Feature\Admin;

/** Modul Pengguna: daftar, filter, pencarian, dan aktif/nonaktif akun. */
class PenggunaAdminTest extends AdminTestCase
{
    public function test_daftar_hanya_berisi_pengguna_dan_berpaginasi_20(): void
    {
        $this->sebagaiAdmin();
        for ($i = 0; $i < 25; $i++) {
            $this->buatAkun('pengguna');
        }

        $res = $this->getJson('/api/admin/pengguna')->assertOk();

        $res->assertJsonCount(20, 'data')->assertJsonPath('total', 25);
        $this->getJson('/api/admin/pengguna?page=2')->assertJsonCount(5, 'data');
    }

    public function test_filter_status_dan_pencarian(): void
    {
        $this->sebagaiAdmin();
        $this->buatAkun('pengguna', ['name' => 'Budi Santoso', 'email' => 'budi@tes.id']);
        $this->buatAkun('pengguna', ['name' => 'Siti', 'email' => 'siti@tes.id', 'aktif' => false]);

        $this->getJson('/api/admin/pengguna?status=nonaktif')->assertJsonPath('total', 1);
        $this->getJson('/api/admin/pengguna?status=aktif')->assertJsonPath('total', 1);
        $this->getJson('/api/admin/pengguna?kata=budi')->assertJsonPath('data.0.nama', 'Budi Santoso');
    }

    public function test_parameter_tidak_valid_ditolak(): void
    {
        $this->sebagaiAdmin();

        $this->getJson('/api/admin/pengguna?status=ngawur')->assertStatus(422);
        $this->getJson('/api/admin/pengguna?kata='.str_repeat('a', 101))->assertStatus(422);
    }

    public function test_menonaktifkan_mencabut_token_dan_menutup_login(): void
    {
        $this->sebagaiAdmin();
        $target = $this->buatAkun('pengguna');
        $target->createToken('somniva');

        $this->patchJson("/api/admin/pengguna/{$target->id}/status", ['aktif' => false])
            ->assertOk()->assertJsonPath('aktif', false);

        $this->assertSame(0, $target->tokens()->count());
        $this->postJson('/api/login', ['email' => $target->email, 'password' => 'rahasia12345'])
            ->assertStatus(422);
    }

    public function test_mengaktifkan_kembali_membuka_login(): void
    {
        $this->sebagaiAdmin();
        $target = $this->buatAkun('pengguna', ['aktif' => false]);

        $this->patchJson("/api/admin/pengguna/{$target->id}/status", ['aktif' => true])->assertOk();

        $this->postJson('/api/login', ['email' => $target->email, 'password' => 'rahasia12345'])->assertOk();
    }

    public function test_akun_admin_tidak_bisa_diubah_dan_isian_wajib(): void
    {
        $this->sebagaiAdmin();
        $adminLain = $this->buatAkun('admin');
        $biasa = $this->buatAkun('pengguna');

        $this->patchJson("/api/admin/pengguna/{$adminLain->id}/status", ['aktif' => false])->assertStatus(422);
        $this->patchJson("/api/admin/pengguna/{$biasa->id}/status", [])->assertStatus(422);
        $this->patchJson('/api/admin/pengguna/99999/status', ['aktif' => false])->assertNotFound();
    }
}
