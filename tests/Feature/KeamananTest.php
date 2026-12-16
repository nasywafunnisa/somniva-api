<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tes pembatasan percobaan dan masa berlaku token. */
class KeamananTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_dibatasi_setelah_lima_percobaan_gagal(): void
    {
        User::factory()->create(['email' => 'rina@contoh.com', 'password' => 'rahasia123']);
        $isi = ['email' => 'rina@contoh.com', 'password' => 'salah-sengaja'];

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', $isi)->assertStatus(422);
        }

        $this->postJson('/api/login', $isi)->assertStatus(429);
    }

    public function test_pembatas_login_dipisah_per_email(): void
    {
        User::factory()->create(['email' => 'a@contoh.com', 'password' => 'rahasia123']);
        User::factory()->create(['email' => 'b@contoh.com', 'password' => 'rahasia123']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => 'a@contoh.com', 'password' => 'salah'])->assertStatus(422);
        }

        // Akun lain dari IP yang sama tidak ikut terkunci.
        $this->postJson('/api/login', ['email' => 'b@contoh.com', 'password' => 'rahasia123'])->assertOk();
    }

    public function test_daftar_dibatasi_setelah_sepuluh_permintaan(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/register', [])->assertStatus(422);
        }

        $this->postJson('/api/register', [])->assertStatus(429);
    }

    public function test_token_yang_sudah_kedaluwarsa_ditolak(): void
    {
        $token = User::factory()->create()->createToken('uji')->plainTextToken;

        $this->travel(31)->days();

        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }
}
