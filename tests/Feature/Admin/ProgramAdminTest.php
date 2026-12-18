<?php

namespace Tests\Feature\Admin;

/** Modul Program Tidur: CRUD, tugas harian, batas 30, dan penomoran ulang. */
class ProgramAdminTest extends AdminTestCase
{
    public function test_program_baru_berstatus_draf_dengan_peserta_nol(): void
    {
        $this->sebagaiAdmin();

        $this->postJson('/api/admin/program', ['nama' => 'Tidur 7 Hari'])
            ->assertCreated()
            ->assertJsonPath('status', 'draf')
            ->assertJsonPath('peserta', 0)
            ->assertJsonPath('tugas', []);
    }

    public function test_validasi_nama_dan_status(): void
    {
        $this->sebagaiAdmin();
        $id = $this->postJson('/api/admin/program', ['nama' => 'Program'])->json('id');

        $this->postJson('/api/admin/program', [])->assertStatus(422);
        $this->patchJson("/api/admin/program/{$id}", ['status' => 'ngawur'])->assertStatus(422);
        $this->patchJson("/api/admin/program/{$id}", ['status' => 'aktif'])->assertOk()->assertJsonPath('status', 'aktif');
    }

    public function test_hapus_tugas_merapikan_nomor_hari(): void
    {
        $this->sebagaiAdmin();
        $id = $this->postJson('/api/admin/program', ['nama' => 'Program'])->json('id');
        foreach (['A', 'B', 'C'] as $t) {
            $this->postJson("/api/admin/program/{$id}/tugas", ['teks' => "Tugas {$t}"])->assertOk();
        }

        $this->putJson("/api/admin/program/{$id}/tugas/2", ['teks' => 'B diubah'])
            ->assertJsonPath('tugas.1.teks', 'B diubah');

        $res = $this->deleteJson("/api/admin/program/{$id}/tugas/1")->assertOk();

        $this->assertSame([1, 2], array_column($res->json('tugas'), 'hari'));
        $this->assertSame(['B diubah', 'Tugas C'], array_column($res->json('tugas'), 'teks'));
    }

    public function test_batas_30_tugas(): void
    {
        $this->sebagaiAdmin();
        $id = $this->postJson('/api/admin/program', ['nama' => 'Program'])->json('id');
        for ($i = 1; $i <= 30; $i++) {
            $this->postJson("/api/admin/program/{$id}/tugas", ['teks' => "Hari {$i}"])->assertOk();
        }

        $this->postJson("/api/admin/program/{$id}/tugas", ['teks' => 'Kelebihan'])->assertStatus(422);
    }

    public function test_hapus_program_ikut_menghapus_tugasnya(): void
    {
        $this->sebagaiAdmin();
        $id = $this->postJson('/api/admin/program', ['nama' => 'Program'])->json('id');
        $this->postJson("/api/admin/program/{$id}/tugas", ['teks' => 'Satu'])->assertOk();

        $this->deleteJson("/api/admin/program/{$id}")->assertNoContent();

        $this->assertDatabaseCount('program', 0);
        $this->assertDatabaseCount('tugas_program', 0);
    }

    public function test_tugas_yang_tidak_ada_memberi_404(): void
    {
        $this->sebagaiAdmin();
        $id = $this->postJson('/api/admin/program', ['nama' => 'Program'])->json('id');

        $this->putJson("/api/admin/program/{$id}/tugas/5", ['teks' => 'x'])->assertNotFound();
        $this->deleteJson("/api/admin/program/{$id}/tugas/5")->assertNotFound();
    }
}
