<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Tes ganti kata sandi dari Profil (PUT /api/akun/sandi). */
class GantiSandiTest extends TestCase
{
    use RefreshDatabase;

    private function isian(array $timpa = []): array
    {
        return array_merge([
            'password_lama' => 'rahasia123',
            'password_baru' => 'sandibaru456',
            'password_baru_confirmation' => 'sandibaru456',
        ], $timpa);
    }

    private function penggunaMasuk(): User
    {
        $user = User::factory()->create(['password' => 'rahasia123']);
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_ganti_sandi_butuh_token(): void
    {
        $this->putJson('/api/akun/sandi', $this->isian())->assertUnauthorized();
    }

    public function test_ganti_sandi_berhasil_dan_bisa_masuk_dengan_sandi_baru(): void
    {
        $user = $this->penggunaMasuk();

        $this->putJson('/api/akun/sandi', $this->isian())->assertOk();

        $this->assertTrue(Hash::check('sandibaru456', $user->fresh()->password));
        $this->assertNotSame('sandibaru456', $user->fresh()->password);

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'sandibaru456',
        ])->assertOk();
        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'rahasia123',
        ])->assertStatus(422);
    }

    public function test_ganti_sandi_menolak_sandi_lama_yang_salah(): void
    {
        $user = $this->penggunaMasuk();

        $this->putJson('/api/akun/sandi', $this->isian(['password_lama' => 'salah-sengaja']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password_lama']);

        $this->assertTrue(Hash::check('rahasia123', $user->fresh()->password));
    }

    public function test_ganti_sandi_menolak_input_kosong(): void
    {
        $this->penggunaMasuk();

        $this->putJson('/api/akun/sandi', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password_lama', 'password_baru']);
    }

    public function test_ganti_sandi_menolak_sandi_baru_yang_pendek(): void
    {
        $this->penggunaMasuk();

        $this->putJson('/api/akun/sandi', $this->isian([
            'password_baru' => 'pendek',
            'password_baru_confirmation' => 'pendek',
        ]))->assertStatus(422)->assertJsonValidationErrors(['password_baru']);
    }

    public function test_ganti_sandi_menolak_konfirmasi_yang_tidak_sama(): void
    {
        $this->penggunaMasuk();

        $this->putJson('/api/akun/sandi', $this->isian(['password_baru_confirmation' => 'beda-sekali']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password_baru']);
    }

    public function test_ganti_sandi_menolak_sandi_baru_yang_sama_dengan_lama(): void
    {
        $this->penggunaMasuk();

        $this->putJson('/api/akun/sandi', $this->isian([
            'password_baru' => 'rahasia123',
            'password_baru_confirmation' => 'rahasia123',
        ]))->assertStatus(422)->assertJsonValidationErrors(['password_baru']);
    }

    public function test_ganti_sandi_tidak_menyentuh_pengguna_lain(): void
    {
        $orangLain = User::factory()->create(['password' => 'milik-orang-lain']);
        $this->penggunaMasuk();

        $this->putJson('/api/akun/sandi', $this->isian())->assertOk();

        $this->assertTrue(Hash::check('milik-orang-lain', $orangLain->fresh()->password));
    }

    public function test_ganti_sandi_mencabut_token_perangkat_lain_tapi_menjaga_yang_dipakai(): void
    {
        $user = User::factory()->create(['password' => 'rahasia123']);
        $tokenIni = $user->createToken('perangkat-ini')->plainTextToken;
        $user->createToken('perangkat-lain');

        $this->withToken($tokenIni)->putJson('/api/akun/sandi', $this->isian())->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => (int) explode('|', $tokenIni)[0],
        ]);
    }
}
