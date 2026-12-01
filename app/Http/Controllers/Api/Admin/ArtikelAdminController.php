<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Artikel;
use Illuminate\Http\Request;

class ArtikelAdminController extends Controller
{
    private function aturan(): array
    {
        return [
            'judul'    => ['required', 'string', 'max:150'],
            'kategori' => ['required', 'in:Kebiasaan,Kafein,Kamar,Relaksasi'],
            'isi'      => ['required', 'string'],
            'terbit'   => ['boolean'],
        ];
    }

    public function index()
    {
        return Artikel::latest()->get();
    }

    public function store(Request $r)
    {
        return response()->json(Artikel::create($r->validate($this->aturan())), 201);
    }

    public function update(Request $r, Artikel $artikel)
    {
        $artikel->update($r->validate($this->aturan()));
        return $artikel;
    }

    public function destroy(Artikel $artikel)
    {
        $artikel->delete();
        return response()->noContent();
    }
}