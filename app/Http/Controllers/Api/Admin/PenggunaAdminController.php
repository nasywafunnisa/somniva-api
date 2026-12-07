<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class PenggunaAdminController extends Controller
{
    public function index(Request $r)
    {
        $q = User::where('peran', 'pengguna');

        if ($r->status === 'aktif')
            $q->where('aktif', true);
        if ($r->status === 'nonaktif')
            $q->where('aktif', false);
        if ($k = $r->kata) {
            $q->where(fn($w) => $w->where('name', 'like', "%$k%")
                ->orWhere('email', 'like', "%$k%"));
        }

        return $q->latest()->paginate(20)->through(fn($u) => [
            'id' => $u->id,
            'nama' => $u->name,
            'email' => $u->email,
            'aktif' => (bool) $u->aktif,
            'daftar' => $u->created_at->toDateString(),
            'terakhir_masuk' => $u->tokens()->max('last_used_at'),
        ]);
    }

    public function ubahStatus(Request $r, User $user)
    {
        $data = $r->validate(['aktif' => ['required', 'boolean']]);
        abort_if($user->peran === 'admin', 422, 'Akun admin tidak bisa diubah.');

        $user->forceFill(['aktif' => $data['aktif']])->save();
        if (!$data['aktif'])
            $user->tokens()->delete();

        return ['id' => $user->id, 'aktif' => $user->aktif];
    }
}