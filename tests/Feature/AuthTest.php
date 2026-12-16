<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Tes alur autentikasi: daftar, masuk, keluar, dan data diri (/me). */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_daftar_berhasil_mengembalikan_token_dan_menyimpan_pengguna(): void
    {
        $respons = $this->postJson('/api/register', [
            'nama' => 'Rina',
            'email' => 'rina@contoh.com',
            'password' => 'rahasia123',
            'target_tidur_jam' => 7,
        ]);

        $respons->assertCreated()
            ->assertJsonStructure(['token', 'pengguna' => ['id', 'nama', 'email', 'target_tidur_jam']])
            ->assertJsonPath('pengguna.nama', 'Rina')
            ->assertJsonPath('pengguna.target_tidur_jam', 7);

        $this->assertDatabaseHas('users', ['email' => 'rina@contoh.com']);
    }

    public function test_kata_sandi_disimpan_dalam_bentuk_hash(): void
    {
        $this->postJson('/api/register', [
            'nama' => 'Rina',
            'email' => 'rina@contoh.com',
            'password' => 'rahasia123',
        ]);

        $this->assertNotSame('rahasia123', User::first()->password);
    }

    public function test_target_tidur_default_delapan_jam_bila_tidak_dikirim(): void
    {
        $this->postJson('/api/register', [
            'nama' => 'Rina',
            'email' => 'rina@contoh.com',
            'password' => 'rahasia123',
        ])->assertCreated()->assertJsonPath('pengguna.target_tidur_jam', 8);
    }

    public function test_daftar_menolak_input_kosong(): void
    {
        $this->postJson('/api/register', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nama', 'email', 'password']);
    }

    public function test_daftar_menolak_email_yang_sudah_dipakai(): void
    {
        User::factory()->create(['email' => 'rina@contoh.com']);

        $this->postJson('/api/register', [
            'nama' => 'Rina Dua',
            'email' => 'rina@contoh.com',
            'password' => 'rahasia123',
        ])->assertStatus(422)->assertJsonValidationErrors(['email']);
    }

    public function test_daftar_menolak_sandi_pendek_dan_target_tidur_tidak_valid(): void
    {
        $this->postJson('/api/register', [
            'nama' => 'Rina',
            'email' => 'rina@contoh.com',
            'password' => '123',
            'target_tidur_jam' => 5,
        ])->assertStatus(422)->assertJsonValidationErrors(['password', 'target_tidur_jam']);
    }

    public function test_masuk_berhasil_dengan_kredensial_benar(): void
    {
        User::factory()->create(['email' => 'rina@contoh.com', 'password' => 'rahasia123']);

        $this->postJson('/api/login', [
            'email' => 'rina@contoh.com',
            'password' => 'rahasia123',
        ])->assertOk()->assertJsonStructure(['token', 'pengguna' => ['id', 'email']]);
    }

    public function test_masuk_gagal_dengan_sandi_salah(): void
    {
        User::factory()->create(['email' => 'rina@contoh.com', 'password' => 'rahasia123']);

        $this->postJson('/api/login', [
            'email' => 'rina@contoh.com',
            'password' => 'salah-sengaja',
        ])->assertStatus(422)->assertJsonValidationErrors(['email']);
    }

    public function test_masuk_gagal_untuk_email_yang_tidak_terdaftar(): void
    {
        $this->postJson('/api/login', [
            'email' => 'tidak-ada@contoh.com',
            'password' => 'apa-saja',
        ])->assertStatus(422)->assertJsonValidationErrors(['email']);
    }

    public function test_me_butuh_token(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
    }

    public function test_me_mengembalikan_data_pengguna_yang_login(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('pengguna.id', $user->id)
            ->assertJsonPath('pengguna.email', $user->email);
    }

    public function test_keluar_menghapus_token_yang_dipakai(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('uji')->plainTextToken;

        $this->withToken($token)->postJson('/api/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
