<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JurnalTidur extends Model
{
    protected $table = 'jurnal_tidur';

    protected $fillable = [
        'user_id',
        'tanggal',
        'jam_tidur',
        'jam_bangun',
        'suasana',
        'stres',
        'kafein',
        'kafein_terakhir',
        'aktif',
        'gadget_menit',
    ];

    protected $casts = [
        'tanggal' => 'date:Y-m-d',
        'stres' => 'integer',
        'kafein' => 'integer',
        'aktif' => 'boolean',
        'gadget_menit' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
