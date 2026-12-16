<?php

namespace App\Http\Resources;

use App\Models\PengingatPengguna;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Bentuk pengaturan pengingat untuk aplikasi.
 *
 * @mixin PengingatPengguna
 */
class PengingatResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'tidur_menit' => $this->tidur_menit,
            'bangun_menit' => $this->bangun_menit,
            'wind_down' => $this->wind_down_aktif,
            'pengingat_tidur' => $this->tidur_aktif,
            'alarm' => $this->alarm_aktif,
            'hari' => array_map('boolval', $this->hari ?? []),
        ];
    }
}
