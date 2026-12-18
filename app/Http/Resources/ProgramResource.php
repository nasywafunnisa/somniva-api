<?php

namespace App\Http\Resources;

use App\Models\ProgramPengguna;
use App\Services\ProgramHarian;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Bentuk status program untuk aplikasi.
 *
 * @mixin ProgramPengguna
 */
class ProgramResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'mulai' => $this->mulai->format('Y-m-d'),
            'hari_aktif' => app(ProgramHarian::class)->hariAktif($this->resource),
            'total' => ProgramHarian::TOTAL,
            // Objek (bukan array) supaya kosong tetap menjadi {} di JSON.
            'centang' => (object) ($this->centang ?? []),
        ];
    }
}
