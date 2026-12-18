<?php

namespace Tests\Feature\Admin;

use App\Models\Artikel;
use App\Services\ImporArtikel;
use Illuminate\Support\Facades\Http;

/** Modul Artikel: CRUD, validasi, sumber unik, dan impor dari tautan. */
class ArtikelAdminTest extends AdminTestCase
{
    private function dataArtikel(array $lain = []): array
    {
        return array_merge([
            'judul' => 'Panduan pernapasan 4-7-8', 'kategori' => 'Relaksasi',
            'isi' => 'Ringkasan yang cukup panjang untuk lolos validasi.', 'terbit' => false,
        ], $lain);
    }

    protected function tearDown(): void
    {
        ImporArtikel::$resolver = null;
        parent::tearDown();
    }

    public function test_buat_ubah_hapus_artikel(): void
    {
        $this->sebagaiAdmin();

        $id = $this->postJson('/api/admin/artikel', $this->dataArtikel())->assertCreated()->json('id');
        $this->putJson("/api/admin/artikel/{$id}", $this->dataArtikel(['terbit' => true]))
            ->assertOk()->assertJsonPath('terbit', true);
        $this->getJson('/api/admin/artikel')->assertJsonCount(1);
        $this->deleteJson("/api/admin/artikel/{$id}")->assertNoContent();
        $this->assertDatabaseCount('artikel', 0);
    }

    public function test_validasi_isian(): void
    {
        $this->sebagaiAdmin();

        $this->postJson('/api/admin/artikel', [])->assertStatus(422)
            ->assertJsonValidationErrors(['judul', 'kategori', 'isi']);
        $this->postJson('/api/admin/artikel', $this->dataArtikel(['kategori' => 'Ngawur']))->assertStatus(422);
        $this->postJson('/api/admin/artikel', $this->dataArtikel(['judul' => str_repeat('x', 151)]))->assertStatus(422);
        $this->postJson('/api/admin/artikel', $this->dataArtikel(['sumber_url' => 'javascript:alert(1)']))->assertStatus(422);
    }

    public function test_sumber_url_tidak_boleh_ganda_tetapi_boleh_diubah_sendiri(): void
    {
        $this->sebagaiAdmin();
        $data = $this->dataArtikel(['sumber_nama' => 'Contoh', 'sumber_url' => 'https://contoh.org/a']);

        $id = $this->postJson('/api/admin/artikel', $data)->assertCreated()->json('id');
        $this->postJson('/api/admin/artikel', $data)->assertStatus(422)->assertJsonValidationErrors('sumber_url');
        $this->putJson("/api/admin/artikel/{$id}", $data)->assertOk();
    }

    public function test_impor_dari_tautan_mengisi_judul_ringkasan_dan_sumber_tanpa_isi_artikel(): void
    {
        $this->sebagaiAdmin();
        ImporArtikel::$resolver = fn () => ['93.184.216.34'];
        Http::fake(['contoh.com/*' => Http::response(
            '<html><head><meta property="og:title" content="Kopi dan tidur | Situs Sehat">'
            .'<meta property="og:site_name" content="Situs Sehat">'
            .'<meta property="og:description" content="Kafein menunda kantuk."></head>'
            .'<body>ISI-PANJANG-RAHASIA</body></html>', 200, ['Content-Type' => 'text/html'])]);

        $res = $this->postJson('/api/admin/artikel/impor', ['url' => 'https://contoh.com/kopi?utm_source=x'])
            ->assertOk()
            ->assertJsonPath('judul', 'Kopi dan tidur')
            ->assertJsonPath('kategori', 'Kafein')
            ->assertJsonPath('sumber_nama', 'Situs Sehat')
            ->assertJsonPath('sumber_url', 'https://contoh.com/kopi');

        $this->assertStringNotContainsString('ISI-PANJANG-RAHASIA', $res->getContent());
    }

    public function test_impor_menolak_tautan_yang_sudah_ada_dan_alamat_internal(): void
    {
        $this->sebagaiAdmin();
        Artikel::create(['judul' => 'Sudah ada', 'kategori' => 'Kamar', 'isi' => 'x', 'sumber_url' => 'https://contoh.com/kopi']);
        ImporArtikel::$resolver = fn () => ['93.184.216.34'];
        Http::fake(['contoh.com/*' => Http::response('<title>Kopi</title>', 200, ['Content-Type' => 'text/html'])]);

        $this->postJson('/api/admin/artikel/impor', ['url' => 'https://contoh.com/kopi/'])
            ->assertStatus(422)->assertJsonValidationErrors('url');

        ImporArtikel::$resolver = null;
        foreach (['http://127.0.0.1/', 'http://localhost/x', 'http://169.254.169.254/', 'http://10.0.0.5/', 'file:///etc/passwd', 'ftp://contoh.com/a'] as $url) {
            $this->postJson('/api/admin/artikel/impor', ['url' => $url])
                ->assertStatus(422)->assertJsonValidationErrors('url');
        }
    }
}
