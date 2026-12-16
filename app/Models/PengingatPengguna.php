<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pengaturan pengingat jadwal tidur milik satu pengguna. */
class PengingatPengguna extends Model
{
    protected $table = 'pengingat_pengguna';

    protected $fillable = [
        'user_id', 'tidur_menit', 'bangun_menit',
        'wind_down_aktif', 'tidur_aktif', 'alarm_aktif', 'hari',
    ];

    protected function casts(): array
    {
        return [
            'tidur_menit' => 'integer',
            'bangun_menit' => 'integer',
            'wind_down_aktif' => 'boolean',
            'tidur_aktif' => 'boolean',
            'alarm_aktif' => 'boolean',
            'hari' => 'array',
        ];
    }
}
