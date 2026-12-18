<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Tes penyimpanan pengaturan pengingat. */
class PengingatTest extends TestCase
{
    use RefreshDatabase;

    private function isian(array $timpa = []): array
    {
        return array_merge([
            'tidur_menit' => 1350,
            'bangun_menit' => 390,
            'wind_down' => true,
            'pengingat_tidur' => true,
            'alarm' => false,
            'hari' => [true, true, true, true, true, false, false],
        ], $timpa);
    }

    public function test_belum_pernah_disimpan_mengembalikan_data_null(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/pengingat')->assertOk()->assertJsonPath('data', null);
    }

    public function test_simpan_lalu_ambil_mengembalikan_nilai_yang_sama(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/pengingat', $this->isian())
            ->assertOk()
            ->assertJsonPath('data.tidur_menit', 1350)
            ->assertJsonPath('data.alarm', false);

        $this->getJson('/api/pengingat')
            ->assertOk()
            ->assertJsonPath('data.bangun_menit', 390)
            ->assertJsonPath('data.hari', [true, true, true, true, true, false, false]);
    }

    public function test_simpan_ulang_memperbarui_bukan_menambah(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/pengingat', $this->isian())->assertOk();
        $this->putJson('/api/pengingat', $this->isian(['tidur_menit' => 1380]))
            ->assertOk()
            ->assertJsonPath('data.tidur_menit', 1380);

        $this->assertDatabaseCount('pengingat_pengguna', 1);
    }

    public function test_simpan_menolak_input_kosong(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/pengingat', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'tidur_menit', 'bangun_menit', 'wind_down', 'pengingat_tidur', 'alarm', 'hari',
            ]);
    }

    public function test_simpan_menolak_nilai_tidak_valid(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/pengingat', $this->isian([
            'tidur_menit' => 2000,
            'wind_down' => 'ya',
            'hari' => [true, false, true],
        ]))->assertStatus(422)
            ->assertJsonValidationErrors(['tidur_menit', 'wind_down', 'hari']);
    }

    public function test_pengaturan_tiap_pengguna_terpisah(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->putJson('/api/pengingat', $this->isian())->assertOk();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/pengingat')->assertOk()->assertJsonPath('data', null);
    }

    public function test_hapus_akun_ikut_menghapus_pengaturan_pengingat(): void
    {
        $user = User::factory()->create(['password' => 'rahasia123']);
        Sanctum::actingAs($user);
        $this->putJson('/api/pengingat', $this->isian())->assertOk();

        $this->deleteJson('/api/akun', ['password' => 'rahasia123'])->assertOk();

        $this->assertDatabaseMissing('pengingat_pengguna', ['user_id' => $user->id]);
    }
}
