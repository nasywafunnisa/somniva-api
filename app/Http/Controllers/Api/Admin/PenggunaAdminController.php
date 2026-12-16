<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Manajemen akun pengguna oleh admin (hanya data akun, bukan catatan tidur pribadi). */
class PenggunaAdminController extends Controller
{
    private const PER_HALAMAN = 20;

    /**
     * Daftar akun pengguna (tanpa admin), terbaru di atas, dengan paginasi.
     *
     * Filter opsional: `status` (semua|aktif|nonaktif) dan `kata` (nama atau email).
     */
    public function index(Request $r)
    {
        $filter = $r->validate([
            'status' => ['nullable', 'in:semua,aktif,nonaktif'],
            'kata'   => ['nullable', 'string', 'max:100'],
        ]);

        $q = User::where('peran', 'pengguna');

        if (($filter['status'] ?? 'semua') === 'aktif') {
            $q->where('aktif', true);
        } elseif (($filter['status'] ?? 'semua') === 'nonaktif') {
            $q->where('aktif', false);
        }

        if (! empty($filter['kata'])) {
            $kata = $filter['kata'];
            $q->where(fn ($w) => $w->where('name', 'like', "%{$kata}%")
                ->orWhere('email', 'like', "%{$kata}%"));
        }

        return $q->latest()->paginate(self::PER_HALAMAN)->through(fn ($u) => [
            'id'     => $u->id,
            'nama'   => $u->name,
            'email'  => $u->email,
            'aktif'  => (bool) $u->aktif,
            'daftar' => $u->created_at->toDateString(),
        ]);
    }

    /**
     * Mengaktifkan atau menonaktifkan akun pengguna.
     *
     * Menonaktifkan juga mencabut semua token, jadi pengguna langsung keluar.
     * Akun admin tidak boleh diubah lewat endpoint ini. Setiap perubahan dicatat di log.
     */
    public function ubahStatus(Request $r, User $user)
    {
        $data = $r->validate(['aktif' => ['required', 'boolean']]);
        abort_if($user->peran === 'admin', 422, 'Akun admin tidak bisa diubah.');

        $user->forceFill(['aktif' => $data['aktif']])->save();
        if (! $data['aktif']) {
            $user->tokens()->delete();
        }

        Log::info('admin.ubah_status_pengguna', [
            'admin_id'  => $r->user()->id,
            'target_id' => $user->id,
            'aktif'     => (bool) $user->aktif,
        ]);

        return ['id' => $user->id, 'aktif' => (bool) $user->aktif];
    }
}