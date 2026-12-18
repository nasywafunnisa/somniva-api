<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Tes CORS: hanya asal yang terdaftar yang boleh memanggil API dari peramban. */
class CorsTest extends TestCase
{
    private function preflight(string $asal)
    {
        return $this->call('OPTIONS', '/api/login', [], [], [], [
            'HTTP_ORIGIN' => $asal,
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'content-type,authorization',
        ]);
    }

    public function test_asal_yang_terdaftar_diizinkan(): void
    {
        config(['cors.allowed_origins' => ['https://somniva.contoh.com']]);

        $this->preflight('https://somniva.contoh.com')
            ->assertHeader('Access-Control-Allow-Origin', 'https://somniva.contoh.com');
    }

    public function test_asal_yang_tidak_terdaftar_ditolak_saat_ada_beberapa_asal_terdaftar(): void
    {
        config(['cors.allowed_origins' => ['https://somniva.contoh.com', 'https://www.somniva.contoh.com']]);

        $this->preflight('https://situs-jahat.example')
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    /**
     * Dengan satu asal terdaftar, pustaka CORS selalu mengirim asal terdaftar itu
     * apa pun asal peminta. Peramban lalu menolak karena tidak cocok dengan
     * asal situs jahat, jadi yang penting header tidak pernah memuat asal jahat.
     */
    public function test_asal_tidak_terdaftar_tidak_pernah_dipantulkan_saat_satu_asal_terdaftar(): void
    {
        config(['cors.allowed_origins' => ['https://somniva.contoh.com']]);

        $respons = $this->preflight('https://situs-jahat.example');

        $this->assertNotSame(
            'https://situs-jahat.example',
            $respons->headers->get('Access-Control-Allow-Origin')
        );
    }

    public function test_tanpa_pengaturan_tidak_ada_asal_luar_yang_diizinkan(): void
    {
        config(['cors.allowed_origins' => [], 'cors.allowed_origins_patterns' => []]);

        $this->preflight('https://apa-saja.example')
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }
}
