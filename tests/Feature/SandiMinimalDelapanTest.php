<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Kata sandi yang dibuat (daftar dan reset) minimal 8 karakter. Masuk tidak
 * dibatasi panjang, supaya akun lama dengan sandi pendek tetap bisa login.
 */
class SandiMinimalDelapanTest extends TestCase
{
    use RefreshDatabase;

    private function daftar(string $sandi)
    {
        return $this->postJson('/api/register', [
            'nama' => 'Rina',
            'email' => 'rina@contoh.com',
            'password' => $sandi,
        ]);
    }

    private function siapkanKodeReset(string $email, string $kode = '123456'): void
    {
        DB::table('reset_sandi')->insert([
            'email' => $email,
            'kode_hash' => Hash::make($kode),
            'kadaluarsa_pada' => now()->addMinutes(15),
            'percobaan' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_daftar_menolak_sandi_tujuh_karakter(): void
    {
        $this->daftar('1234567')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    public function test_daftar_menerima_sandi_delapan_karakter(): void
    {
        $this->daftar('12345678')->assertCreated();
    }

    public function test_reset_menolak_sandi_tujuh_karakter(): void
    {
        $user = User::factory()->create(['password' => 'sandi-lama-1']);
        $this->siapkanKodeReset($user->email);

        $this->postJson('/api/reset-sandi', [
            'email' => $user->email,
            'kode' => '123456',
            'password' => '1234567',
        ])->assertStatus(422)->assertJsonValidationErrors(['password']);

        $this->assertTrue(Hash::check('sandi-lama-1', $user->fresh()->password));
    }

    public function test_reset_menerima_sandi_delapan_karakter_dan_bisa_masuk(): void
    {
        $user = User::factory()->create(['password' => 'sandi-lama-1']);
        $this->siapkanKodeReset($user->email);

        $this->postJson('/api/reset-sandi', [
            'email' => $user->email,
            'kode' => '123456',
            'password' => 'sandibaru8',
        ])->assertOk();

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'sandibaru8',
        ])->assertOk();
    }

    public function test_masuk_tidak_membatasi_panjang_sandi_akun_lama(): void
    {
        $user = User::factory()->create(['password' => '123456']);

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => '123456',
        ])->assertOk();
    }
}
