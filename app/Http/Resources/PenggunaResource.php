<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Bentuk data pengguna yang boleh dilihat aplikasi.
 * Hanya field yang dibutuhkan; kata sandi dan token tidak pernah ikut.
 *
 * @mixin User
 */
class PenggunaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->name,
            'email' => $this->email,
            'peran' => $this->peran,
            'target_tidur_jam' => $this->target_tidur_jam,
            // Kolom bertipe TIME dikirim sebagai "HH:MM" (tanpa detik).
            'jam_bangun' => $this->jam_bangun
                ? substr((string) $this->jam_bangun, 0, 5)
                : null,
        ];
    }
}
