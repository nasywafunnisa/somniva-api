<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Artikel;
use App\Services\ImporArtikel;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ArtikelAdminController extends Controller
{
    private function aturan(?int $idSaatIni = null): array
    {
        return [
            'judul'       => ['required', 'string', 'max:150'],
            'kategori'    => ['required', 'in:Kebiasaan,Kafein,Kamar,Relaksasi'],
            'isi'         => ['required', 'string'],
            'terbit'      => ['boolean'],
            'sumber_nama' => ['nullable', 'string', 'max:100'],
            'sumber_url'  => [
                'nullable', 'url:http,https', 'max:500',
                Rule::unique('artikel', 'sumber_url')->ignore($idSaatIni),
            ],
        ];
    }

    private function pesan(): array
    {
        return ['sumber_url.unique' => 'Artikel dari sumber ini sudah ada.'];
    }

    public function index()
    {
        return Artikel::latest()->get();
    }

    /** Mengambil judul dan deskripsi singkat dari sebuah tautan (belum menyimpan apa pun). */
    public function impor(Request $r, ImporArtikel $impor)
    {
        $r->validate(['url' => ['required', 'string', 'max:500']]);

        try {
            $hasil = $impor->ambil($r->string('url')->toString());
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['url' => [$e->getMessage()]]);
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'url' => ['Tidak bisa mengambil halaman itu. Coba tautan lain.'],
            ]);
        }

        $ada = Artikel::where('sumber_url', $hasil['sumber_url'])->first();
        if ($ada) {
            throw ValidationException::withMessages([
                'url' => ['Artikel dari sumber ini sudah ada: "'.$ada->judul.'".'],
            ]);
        }

        return $hasil;
    }

    public function store(Request $r)
    {
        return response()->json(
            Artikel::create($r->validate($this->aturan(), $this->pesan())),
            201
        );
    }

    public function update(Request $r, Artikel $artikel)
    {
        $artikel->update($r->validate($this->aturan($artikel->id), $this->pesan()));

        return $artikel;
    }

    public function destroy(Artikel $artikel)
    {
        $artikel->delete();

        return response()->noContent();
    }
}