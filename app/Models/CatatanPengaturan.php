<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CatatanPengaturan extends Model
{
    protected $table = 'catatan_pengaturan';

    protected $fillable = ['teks', 'admin'];
}
