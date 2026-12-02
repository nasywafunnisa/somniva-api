<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Tes profil, privasi, dan hapus akun. */
class ProfilTest extends TestCase
{
    use RefreshDatabase;

    private function isianProfil(array $timpa = []): array
    {
        return array_merge([
            'nama' => 'Nama Baru',
            'email' => 'baru@contoh.com',
            'target_tidur_jam' => 7,
            'jam_bangun' => '06:00',
        ], $timpa);
    }

    public function test_endpoint_profil_butuh_token(): void
    {
        $this->putJson('/api/profil', $this->isianProfil())->assertUnauthorized();
        $this->getJson('/api/privasi')->assertUnauthorized();
        $this->putJson('/api/privasi', [])->assertUnauthorized();
        $this->deleteJson('/api/akun')->assertUnauthorized();
    }

    public function test_ubah_profil_berhasil_dan_tersimpan(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/profil', $this->isianProfil())
            ->assertOk()
            ->assertJsonPath('pengguna.nama', 'Nama Baru')
            ->assertJsonPath('pengguna.jam_bangun', '06:00');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Baru',
            'email' => 'baru@contoh.com',
            'target_tidur_jam' => 7,
        ]);
    }

    public function test_ubah_profil_boleh_memakai_email_sendiri(): void
    {
        $user = User::factory()->create(['email' => 'saya@contoh.com']);
        Sanctum::actingAs($user);

        $this->putJson('/api/profil', $this->isianProfil(['email' => 'saya@contoh.com']))->assertOk();
    }

    public function test_ubah_profil_menolak_email_milik_akun_lain(): void
    {
        User::factory()->create(['email' => 'dipakai@contoh.com']);
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/profil', $this->isianProfil(['email' => 'dipakai@contoh.com']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_ubah_profil_menolak_input_tidak_valid(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/profil', $this->isianProfil([
            'nama' => '',
            'email' => 'bukan-email',
            'target_tidur_jam' => 20,
            'jam_bangun' => '99:99',
        ]))->assertStatus(422)
            ->assertJsonValidationErrors(['nama', 'email', 'target_tidur_jam', 'jam_bangun']);
    }

    public function test_ubah_profil_tidak_bisa_mengubah_peran(): void
    {
        $user = User::factory()->create();
        $peranAwal = $user->fresh()->peran;
        Sanctum::actingAs($user);

        $this->putJson('/api/profil', $this->isianProfil(['peran' => 'admin']))->assertOk();

        $this->assertSame($peranAwal, $user->fresh()->peran);
    }

    public function test_ubah_privasi_sebagian_dan_tersimpan(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/privasi', ['analisis_korelasi' => false])
            ->assertOk()
            ->assertJsonPath('data.analisis_korelasi', false);

        $this->getJson('/api/privasi')
            ->assertOk()
            ->assertJsonPath('data.analisis_korelasi', false)
            ->assertJsonStructure(['data' => ['simpan_riwayat', 'analisis_korelasi', 'rekomendasi_pribadi']]);
    }

    public function test_ubah_privasi_menolak_nilai_bukan_boolean(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/privasi', ['simpan_riwayat' => 'mungkin'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['simpan_riwayat']);
    }

        public function test_hapus_akun_menghapus_pengguna_jurnal_dan_token(): void
    {
        $user = User::factory()->create(['password' => 'rahasia123']);
        $user->createToken('uji');
        Sanctum::actingAs($user);

        $this->postJson('/api/jurnal', [
            'tanggal' => '2026-11-10', 'jam_tidur' => '23:00', 'jam_bangun' => '06:30',
            'suasana' => 'Biasa', 'stres' => 3, 'kafein' => 0, 'aktif' => false, 'gadget_menit' => 10,
        ])->assertCreated();

        $this->deleteJson('/api/akun', ['password' => 'rahasia123'])->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('jurnal_tidur', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $user->id]);
    }

    public function test_hapus_akun_tidak_menyentuh_pengguna_lain(): void
    {
        $orangLain = User::factory()->create();
        Sanctum::actingAs(User::factory()->create(['password' => 'rahasia123']));

        $this->deleteJson('/api/akun', ['password' => 'rahasia123'])->assertOk();

        $this->assertDatabaseHas('users', ['id' => $orangLain->id]);
    }

    public function test_hapus_akun_menolak_permintaan_tanpa_kata_sandi(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->deleteJson('/api/akun')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);

        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_hapus_akun_menolak_kata_sandi_yang_salah(): void
    {
        $user = User::factory()->create(['password' => 'rahasia123']);
        Sanctum::actingAs($user);

        $this->deleteJson('/api/akun', ['password' => 'salah-sengaja'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);

        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }
}