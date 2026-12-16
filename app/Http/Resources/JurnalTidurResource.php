<?php

namespace App\Http\Resources;

use App\Models\JurnalTidur;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Bentuk satu catatan tidur untuk aplikasi. Kolom TIME dikirim "HH:MM".
 *
 * @mixin JurnalTidur
 */
class JurnalTidurResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tanggal' => $this->tanggal->format('Y-m-d'),
            'jam_tidur' => substr((string) $this->jam_tidur, 0, 5),
            'jam_bangun' => substr((string) $this->jam_bangun, 0, 5),
            'suasana' => $this->suasana,
            'stres' => $this->stres,
            'kafein' => $this->kafein,
            'kafein_terakhir' => $this->kafein_terakhir
                ? substr((string) $this->kafein_terakhir, 0, 5)
                : null,
            'aktif' => $this->aktif,
            'gadget_menit' => $this->gadget_menit,
        ];
    }
}
