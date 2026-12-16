<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';
    protected $fillable = ['kunci', 'nilai'];

    /** Nilai awal sebelum admin pernah mengubahnya. */
    public const BAWAAN = [
        'pendaftaran_buka' => true,
        'notifikasi_email' => true,
        'pemeliharaan'     => false,
    ];

    /** @return array<string, bool> */
    public static function semua(): array
    {
        $tersimpan = static::query()->pluck('nilai', 'kunci');
        $hasil = [];
        foreach (self::BAWAAN as $kunci => $bawaan) {
            $hasil[$kunci] = $tersimpan->has($kunci) ? (bool) $tersimpan[$kunci] : $bawaan;
        }

        return $hasil;
    }

    public static function aktif(string $kunci): bool
    {
        return self::semua()[$kunci] ?? false;
    }

    public static function atur(string $kunci, bool $nilai): void
    {
        static::query()->updateOrCreate(['kunci' => $kunci], ['nilai' => $nilai]);
    }
}