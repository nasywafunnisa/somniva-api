<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Tes jurnal tidur: simpan/perbarui, daftar, hapus, dan isolasi antar pengguna. */
class JurnalTest extends TestCase
{
    use RefreshDatabase;

    /** Isian jurnal yang valid; bisa ditimpa per tes. */
    private function isian(array $timpa = []): array
    {
        return array_merge([
            'tanggal' => '2026-11-10',
            'jam_tidur' => '23:00',
            'jam_bangun' => '06:30',
            'suasana' => 'Tenang',
            'stres' => 2,
            'kafein' => 1,
            'kafein_terakhir' => '14:00',
            'aktif' => true,
            'gadget_menit' => 30,
        ], $timpa);
    }

    public function test_semua_endpoint_jurnal_butuh_token(): void
    {
        $this->getJson('/api/jurnal')->assertUnauthorized();
        $this->postJson('/api/jurnal', $this->isian())->assertUnauthorized();
        $this->deleteJson('/api/jurnal')->assertUnauthorized();
    }

    public function test_simpan_catatan_baru_mengembalikan_201(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/jurnal', $this->isian())
            ->assertCreated()
            ->assertJsonPath('data.tanggal', '2026-11-10')
            ->assertJsonPath('data.jam_tidur', '23:00')
            ->assertJsonPath('data.jam_bangun', '06:30');

        $this->assertDatabaseCount('jurnal_tidur', 1);
    }

    public function test_simpan_di_tanggal_yang_sama_memperbarui_bukan_menambah(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/jurnal', $this->isian())->assertCreated();
        $this->postJson('/api/jurnal', $this->isian(['stres' => 5]))
            ->assertOk()
            ->assertJsonPath('data.stres', 5);

        $this->assertDatabaseCount('jurnal_tidur', 1);
    }

    public function test_tanpa_kafein_jam_kafein_terakhir_dikosongkan(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/jurnal', $this->isian(['kafein' => 0, 'kafein_terakhir' => '15:00']))
            ->assertCreated()
            ->assertJsonPath('data.kafein_terakhir', null);
    }

    public function test_simpan_menolak_input_kosong(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/jurnal', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'jam_tidur', 'jam_bangun', 'suasana', 'stres', 'kafein', 'aktif', 'gadget_menit',
            ]);
    }

    public function test_simpan_menolak_nilai_di_luar_batas(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/jurnal', $this->isian([
            'suasana' => 'Marah',
            'stres' => 9,
            'kafein' => 20,
            'gadget_menit' => 5000,
            'jam_tidur' => '25:99',
        ]))->assertStatus(422)->assertJsonValidationErrors([
            'suasana', 'stres', 'kafein', 'gadget_menit', 'jam_tidur',
        ]);
    }

    public function test_daftar_hanya_berisi_catatan_milik_sendiri_urut_tanggal(): void
    {
        $saya = User::factory()->create();
        $orangLain = User::factory()->create();

        Sanctum::actingAs($orangLain);
        $this->postJson('/api/jurnal', $this->isian(['tanggal' => '2026-11-01']))->assertCreated();

        Sanctum::actingAs($saya);
        $this->postJson('/api/jurnal', $this->isian(['tanggal' => '2026-11-12']))->assertCreated();
        $this->postJson('/api/jurnal', $this->isian(['tanggal' => '2026-11-11']))->assertCreated();

        $this->getJson('/api/jurnal')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.tanggal', '2026-11-11')
            ->assertJsonPath('data.1.tanggal', '2026-11-12');
    }

    public function test_hapus_semua_hanya_menghapus_milik_sendiri(): void
    {
        $saya = User::factory()->create();
        $orangLain = User::factory()->create();

        Sanctum::actingAs($orangLain);
        $this->postJson('/api/jurnal', $this->isian())->assertCreated();

        Sanctum::actingAs($saya);
        $this->postJson('/api/jurnal', $this->isian())->assertCreated();

        $this->deleteJson('/api/jurnal')->assertOk()->assertJsonPath('jumlah', 1);

        $this->assertDatabaseMissing('jurnal_tidur', ['user_id' => $saya->id]);
        $this->assertDatabaseHas('jurnal_tidur', ['user_id' => $orangLain->id]);
    }

    public function test_simpan_riwayat_dimatikan_catatan_tidak_disimpan(): void
    {
        Sanctum::actingAs(User::factory()->create(['simpan_riwayat' => false]));

        $this->postJson('/api/jurnal', $this->isian())
            ->assertOk()
            ->assertJsonPath('tersimpan', false)
            ->assertJsonPath('data.jam_tidur', '23:00');

        $this->assertDatabaseCount('jurnal_tidur', 0);
    }

    public function test_simpan_riwayat_menyala_catatan_ditandai_tersimpan(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/jurnal', $this->isian())
            ->assertCreated()
            ->assertJsonPath('tersimpan', true);
    }

}