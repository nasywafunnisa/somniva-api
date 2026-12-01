<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Program;
use Illuminate\Http\Request;

class ProgramAdminController extends Controller
{
    private const MAKS_TUGAS = 30;

    private function bentuk(Program $p): array
    {
        return [
            'id'      => $p->id,
            'nama'    => $p->nama,
            'status'  => $p->status,
            'peserta' => $p->peserta,
            'tugas'   => $p->tugas->map(fn ($t) => [
                'hari' => $t->hari,
                'teks' => $t->teks,
            ])->values(),
        ];
    }

    public function index()
    {
        return Program::with('tugas')->latest('id')->get()
            ->map(fn ($p) => $this->bentuk($p));
    }

    public function store(Request $r)
    {
        $data = $r->validate(['nama' => ['required', 'string', 'max:120']]);
        $p = Program::create(['nama' => $data['nama'], 'status' => 'draf']);

        return response()->json($this->bentuk($p->load('tugas')), 201);
    }

    public function update(Request $r, Program $program)
    {
        $data = $r->validate([
            'nama'   => ['sometimes', 'required', 'string', 'max:120'],
            'status' => ['sometimes', 'in:aktif,draf,nonaktif'],
        ]);
        $program->update($data);

        return $this->bentuk($program->load('tugas'));
    }

    public function destroy(Program $program)
    {
        $program->tugas()->delete();
        $program->delete();

        return response()->noContent();
    }

    public function tambahTugas(Request $r, Program $program)
    {
        $data = $r->validate(['teks' => ['required', 'string', 'max:200']]);
        $jumlah = $program->tugas()->count();
        abort_if($jumlah >= self::MAKS_TUGAS, 422, 'Satu program maksimal 30 tugas harian.');

        $program->tugas()->create(['hari' => $jumlah + 1, 'teks' => $data['teks']]);

        return $this->bentuk($program->load('tugas'));
    }

    public function ubahTugas(Request $r, Program $program, int $hari)
    {
        $data = $r->validate(['teks' => ['required', 'string', 'max:200']]);
        $program->tugas()->where('hari', $hari)->firstOrFail()->update(['teks' => $data['teks']]);

        return $this->bentuk($program->load('tugas'));
    }

    public function hapusTugas(Program $program, int $hari)
    {
        $program->tugas()->where('hari', $hari)->firstOrFail()->delete();

        // Nomor hari sesudahnya digeser naik, sama seperti di tampilan.
        $program->tugas()->orderBy('hari')->get()
            ->each(fn ($t, $i) => $t->update(['hari' => $i + 1]));

        return $this->bentuk($program->load('tugas'));
    }
}