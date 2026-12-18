<?php

namespace Tests\Feature\Admin;

use App\Models\Artikel;
use App\Models\Program;

/** Modul Pengaturan sistem dan Statistik dashboard. */
class PengaturanDanStatistikTest extends AdminTestCase
{
    public function test_pengaturan_awal_dan_perubahan_dicatat_dengan_nama_admin(): void
    {
        $admin = $this->sebagaiAdmin();

        $this->getJson('/api/admin/pengaturan')->assertOk()
            ->assertJsonPath('pendaftaran_buka', true)
            ->assertJsonPath('notifikasi_email', true)
            ->assertJsonPath('pemeliharaan', false)
            ->assertJsonCount(0, 'catatan');

        $this->patchJson('/api/admin/pengaturan', ['pendaftaran_buka' => false])
            ->assertOk()
            ->assertJsonPath('pendaftaran_buka', false)
            ->assertJsonPath('catatan.0.teks', 'Pendaftaran ditutup')
            ->assertJsonPath('catatan.0.admin', $admin->name);

        // Mengirim nilai yang sama tidak menambah catatan.
        $this->patchJson('/api/admin/pengaturan', ['pendaftaran_buka' => false])->assertJsonCount(1, 'catatan');
    }

    public function test_nilai_pengaturan_harus_boolean(): void
    {
        $this->sebagaiAdmin();

        $this->patchJson('/api/admin/pengaturan', ['pemeliharaan' => 'abc'])->assertStatus(422);
    }

    public function test_pendaftaran_ditutup_menolak_register_dan_status_publik_mengikuti(): void
    {
        $this->sebagaiAdmin();
        $this->patchJson('/api/admin/pengaturan', ['pendaftaran_buka' => false, 'pemeliharaan' => true])->assertOk();
        $this->app['auth']->forgetGuards();

        $this->postJson('/api/register', ['nama' => 'Siti', 'email' => 'siti@tes.id', 'password' => 'password123'])
            ->assertStatus(422)->assertJsonValidationErrors('email');
        $this->getJson('/api/status')->assertOk()
            ->assertExactJson(['pemeliharaan' => true, 'pendaftaran_buka' => false]);
    }

    public function test_statistik_menghitung_dari_data_asli(): void
    {
        $this->sebagaiAdmin();
        $lama = $this->buatAkun('pengguna');
        $lama->forceFill(['created_at' => now()->subDays(40)])->save();
        $baru = $this->buatAkun('pengguna');
        $baru->createToken('somniva');

        Artikel::create(['judul' => 'A', 'kategori' => 'Kamar', 'isi' => 'x', 'terbit' => true]);
        Artikel::create(['judul' => 'B', 'kategori' => 'Kamar', 'isi' => 'x', 'terbit' => false]);
        $p = Program::create(['nama' => 'Terbanyak']);
        $p->forceFill(['peserta' => 120])->save();

        $res = $this->getJson('/api/admin/statistik')->assertOk();

        $res->assertJsonPath('total_pengguna', 2)
            ->assertJsonPath('pengguna_baru_bulan_ini', 1)
            ->assertJsonPath('aktif_7_hari', 1)
            ->assertJsonPath('artikel_terbit', 1)
            ->assertJsonPath('artikel_draf', 1)
            ->assertJsonPath('peserta_program', 120)
            ->assertJsonPath('program_terbanyak', 'Terbanyak')
            ->assertJsonCount(7, 'pendaftar_7_hari');
        $this->assertSame(1, array_sum(array_column($res->json('pendaftar_7_hari'), 'jumlah')));
    }
}
