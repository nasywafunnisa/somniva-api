<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Tes program 14 hari: status, centang tugas, mulai ulang, dan endpoint demo. */
class ProgramTest extends TestCase
{
    use RefreshDatabase;

    public function test_endpoint_program_butuh_token(): void
    {
        $this->getJson('/api/program')->assertUnauthorized();
        $this->postJson('/api/program/mulai')->assertUnauthorized();
        $this->putJson('/api/program/centang', [])->assertUnauthorized();
    }

    public function test_pengguna_baru_otomatis_mulai_di_hari_pertama(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/program')
            ->assertOk()
            ->assertJsonPath('data.hari_aktif', 1)
            ->assertJsonPath('data.total', 14)
            ->assertJsonPath('data.centang', []);
    }

    public function test_mencentang_tugas_hari_ini_tersimpan_lalu_bisa_dibatalkan(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/program/centang', ['hari' => 1, 'tugas' => 0, 'dicentang' => true])
            ->assertOk()
            ->assertJson(['data' => ['centang' => ['1' => [0]]]]);

        $this->putJson('/api/program/centang', ['hari' => 1, 'tugas' => 0, 'dicentang' => false])
            ->assertOk()
            ->assertJsonPath('data.centang', []);
    }

    public function test_mencentang_dua_kali_tidak_menggandakan_tugas(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $isi = ['hari' => 1, 'tugas' => 1, 'dicentang' => true];

        $this->putJson('/api/program/centang', $isi)->assertOk();
        $this->putJson('/api/program/centang', $isi)
            ->assertOk()
            ->assertJson(['data' => ['centang' => ['1' => [1]]]]);
    }

    public function test_tidak_bisa_mencentang_tugas_hari_lain(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/program/centang', ['hari' => 2, 'tugas' => 0, 'dicentang' => true])
            ->assertStatus(422);
    }

    public function test_centang_menolak_input_tidak_valid(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/program/centang', ['hari' => 99, 'tugas' => 7, 'dicentang' => 'ya'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['hari', 'tugas', 'dicentang']);
    }

    public function test_hari_aktif_mengikuti_tanggal_mulai(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/program/mulai', ['tanggal' => now()->subDays(3)->toDateString()])
            ->assertOk()
            ->assertJsonPath('data.hari_aktif', 4);
    }

    public function test_hari_aktif_tidak_melebihi_empat_belas(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/program/mulai', ['tanggal' => now()->subDays(60)->toDateString()])
            ->assertOk()
            ->assertJsonPath('data.hari_aktif', 14);
    }

    public function test_mulai_ulang_mengosongkan_centang(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/program/centang', ['hari' => 1, 'tugas' => 0, 'dicentang' => true])->assertOk();

        $this->postJson('/api/program/mulai')
            ->assertOk()
            ->assertJsonPath('data.hari_aktif', 1)
            ->assertJsonPath('data.centang', []);
    }

    public function test_program_tiap_pengguna_terpisah(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->putJson('/api/program/centang', ['hari' => 1, 'tugas' => 0, 'dicentang' => true])->assertOk();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/program')->assertOk()->assertJsonPath('data.centang', []);
    }

    public function test_endpoint_demo_ditolak_di_luar_lingkungan_lokal(): void
    {
        Sanctum::actingAs(User::factory()->create());

        // Lingkungan tes adalah "testing", bukan "local".
        $this->postJson('/api/program/maju-demo')->assertNotFound();
    }

    public function test_endpoint_demo_memajukan_satu_hari_di_lingkungan_lokal(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->app->detectEnvironment(fn () => 'local');

        $this->postJson('/api/program/maju-demo')
            ->assertOk()
            ->assertJsonPath('data.hari_aktif', 2);
    }
}
