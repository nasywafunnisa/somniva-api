<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Alur lupa kata sandi: kirim kode, cek kode, lalu reset.
 * Tes ini mengunci perilaku API supaya perapian kode di baliknya aman.
 */
class LupaSandiTest extends TestCase
{
    use RefreshDatabase;

    private const KODE = '123456';

    private const PESAN_KODE_SALAH = 'Kode salah atau sudah kedaluwarsa.';

    /** Menyimpan kode reset untuk [$email], seolah-olah sudah dikirim. */
    private function simpanKode(string $email, array $ubah = []): void
    {
        DB::table('reset_sandi')->insert(array_merge([
            'email' => $email,
            'kode_hash' => Hash::make(self::KODE),
            'kadaluarsa_pada' => now()->addMinutes(15),
            'percobaan' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ], $ubah));
    }

    private function barisKode(string $email): ?object
    {
        return DB::table('reset_sandi')->where('email', $email)->first();
    }

    private function reset(string $email, string $kode, string $sandi = 'sandibaru123')
    {
        return $this->postJson('/api/reset-sandi', [
            'email' => $email,
            'kode' => $kode,
            'password' => $sandi,
        ]);
    }

    // ---------------------------------------------------------------- kirim kode

    public function test_kirim_kode_menyimpan_kode_berhash_dan_berlaku_15_menit(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/lupa-sandi', ['email' => $user->email])
            ->assertOk()
            ->assertJson(['pesan' => 'Jika email terdaftar, kode 6 digit sudah dikirim.'])
            ->assertJsonMissingPath('kode_uji');

        $baris = $this->barisKode($user->email);
        $this->assertNotNull($baris);
        $this->assertSame(0, (int) $baris->percobaan);
        $this->assertMatchesRegularExpression('/^\$2y\$/', $baris->kode_hash);
        $this->assertTrue(
            Carbon::parse($baris->kadaluarsa_pada)
                ->between(now()->addMinutes(14), now()->addMinutes(15)->addSecond())
        );
    }

    public function test_kirim_kode_untuk_email_tak_terdaftar_dijawab_sama_dan_tidak_menyimpan_apa_pun(): void
    {
        $this->postJson('/api/lupa-sandi', ['email' => 'tidakada@contoh.test'])
            ->assertOk()
            ->assertJson(['pesan' => 'Jika email terdaftar, kode 6 digit sudah dikirim.']);

        $this->assertDatabaseCount('reset_sandi', 0);
    }

    public function test_kirim_kode_menolak_email_yang_tidak_valid(): void
    {
        $this->postJson('/api/lupa-sandi', ['email' => 'bukan-email'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_kode_uji_ikut_dikirim_hanya_di_lingkungan_local(): void
    {
        $this->app['env'] = 'local';
        $user = User::factory()->create();

        $kode = $this->postJson('/api/lupa-sandi', ['email' => $user->email])
            ->assertOk()
            ->json('kode_uji');

        $this->assertMatchesRegularExpression('/^\d{6}$/', $kode);
        $this->assertTrue(Hash::check($kode, $this->barisKode($user->email)->kode_hash));
    }

    public function test_kirim_kode_ulang_menimpa_kode_lama_dan_menyetel_ulang_percobaan(): void
    {
        $user = User::factory()->create();
        $this->simpanKode($user->email, ['percobaan' => 4]);

        $this->postJson('/api/lupa-sandi', ['email' => $user->email])->assertOk();

        $this->assertDatabaseCount('reset_sandi', 1);
        $this->assertSame(0, (int) $this->barisKode($user->email)->percobaan);
    }

    // ------------------------------------------------------------------ cek kode

    public function test_cek_kode_benar(): void
    {
        $user = User::factory()->create();
        $this->simpanKode($user->email);

        $this->postJson('/api/cek-kode', ['email' => $user->email, 'kode' => self::KODE])
            ->assertOk()
            ->assertJson(['pesan' => 'Kode benar.']);
    }

    public function test_cek_kode_salah_ditolak_dan_percobaan_bertambah(): void
    {
        $user = User::factory()->create();
        $this->simpanKode($user->email);

        $this->postJson('/api/cek-kode', ['email' => $user->email, 'kode' => '000000'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['kode'])
            ->assertJsonPath('errors.kode.0', self::PESAN_KODE_SALAH);

        $this->assertSame(1, (int) $this->barisKode($user->email)->percobaan);
    }

    public function test_cek_kode_kedaluwarsa_ditolak(): void
    {
        $user = User::factory()->create();
        $this->simpanKode($user->email, ['kadaluarsa_pada' => now()->subMinute()]);

        $this->postJson('/api/cek-kode', ['email' => $user->email, 'kode' => self::KODE])
            ->assertStatus(422)
            ->assertJsonPath('errors.kode.0', self::PESAN_KODE_SALAH);
    }

    public function test_cek_kode_setelah_lima_percobaan_salah_ditolak_walau_kodenya_benar(): void
    {
        $user = User::factory()->create();
        $this->simpanKode($user->email);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/cek-kode', ['email' => $user->email, 'kode' => '000000'])
                ->assertStatus(422);
        }

        $this->postJson('/api/cek-kode', ['email' => $user->email, 'kode' => self::KODE])
            ->assertStatus(422)
            ->assertJsonPath('errors.kode.0', self::PESAN_KODE_SALAH);
    }

    public function test_cek_kode_tanpa_kode_terkirim_dijawab_sama_dengan_kode_salah(): void
    {
        $this->postJson('/api/cek-kode', ['email' => 'siapa@contoh.test', 'kode' => self::KODE])
            ->assertStatus(422)
            ->assertJsonPath('errors.kode.0', self::PESAN_KODE_SALAH);
    }

    public function test_cek_kode_menolak_kode_yang_bukan_enam_digit(): void
    {
        $this->postJson('/api/cek-kode', ['email' => 'siapa@contoh.test', 'kode' => '12ab'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['kode']);
    }

    // --------------------------------------------------------------------- reset

    public function test_reset_mengganti_sandi_mencabut_semua_sesi_dan_menghapus_kode(): void
    {
        $user = User::factory()->create();
        $user->createToken('hp');
        $user->createToken('web');
        $this->simpanKode($user->email);

        $this->reset($user->email, self::KODE)
            ->assertOk()
            ->assertJson(['pesan' => 'Kata sandi berhasil diubah. Silakan masuk.']);

        $this->assertTrue(Hash::check('sandibaru123', $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());
        $this->assertNull($this->barisKode($user->email));
    }

    public function test_reset_dengan_kode_salah_ditolak_dan_sandi_tidak_berubah(): void
    {
        $user = User::factory()->create();
        $sandiLama = $user->password;
        $this->simpanKode($user->email);

        $this->reset($user->email, '000000')
            ->assertStatus(422)
            ->assertJsonPath('errors.kode.0', self::PESAN_KODE_SALAH);

        $this->assertSame($sandiLama, $user->fresh()->password);
        $this->assertSame(1, (int) $this->barisKode($user->email)->percobaan);
    }

    public function test_reset_dengan_kode_kedaluwarsa_ditolak(): void
    {
        $user = User::factory()->create();
        $sandiLama = $user->password;
        $this->simpanKode($user->email, ['kadaluarsa_pada' => now()->subMinute()]);

        $this->reset($user->email, self::KODE)->assertStatus(422);

        $this->assertSame($sandiLama, $user->fresh()->password);
    }

    public function test_reset_setelah_lima_percobaan_salah_ditolak(): void
    {
        $user = User::factory()->create();
        $this->simpanKode($user->email, ['percobaan' => 5]);

        $this->reset($user->email, self::KODE)->assertStatus(422);
    }

    public function test_kode_tidak_bisa_dipakai_dua_kali(): void
    {
        $user = User::factory()->create();
        $this->simpanKode($user->email);

        $this->reset($user->email, self::KODE)->assertOk();
        $this->reset($user->email, self::KODE, 'sandikedua123')->assertStatus(422);

        $this->assertTrue(Hash::check('sandibaru123', $user->fresh()->password));
    }

    public function test_reset_tidak_menyentuh_pengguna_lain(): void
    {
        $user = User::factory()->create();
        $lain = User::factory()->create();
        $sandiLain = $lain->password;
        $lain->createToken('hp');
        $this->simpanKode($user->email);

        $this->reset($user->email, self::KODE)->assertOk();

        $this->assertSame($sandiLain, $lain->fresh()->password);
        $this->assertSame(1, $lain->tokens()->count());
    }
}
