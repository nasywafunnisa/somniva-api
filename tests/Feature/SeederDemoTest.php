<?php

namespace Tests\Feature;

use Database\Seeders\JurnalContohSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tes pengaman seeder demo: akun berkata sandi umum hanya boleh dibuat di lokal. */
class SeederDemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_demo_berjalan_di_lingkungan_testing(): void
    {
        (new JurnalContohSeeder)->run();

        $this->assertDatabaseHas('users', ['email' => 'demo@somniva.test']);
        $this->assertDatabaseCount('jurnal_tidur', 14);
    }

    public function test_seeder_demo_dilewati_di_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        (new JurnalContohSeeder)->run();

        $this->assertDatabaseMissing('users', ['email' => 'demo@somniva.test']);
    }

    public function test_seeder_demo_dilewati_di_lingkungan_selain_local_dan_testing(): void
    {
        $this->app->detectEnvironment(fn () => 'staging');

        (new JurnalContohSeeder)->run();

        $this->assertDatabaseMissing('users', ['email' => 'demo@somniva.test']);
    }
}
