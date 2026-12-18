<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Artikel extends Model
{
    protected $table = 'artikel';

    protected $fillable = ['judul', 'kategori', 'isi', 'terbit', 'sumber_nama', 'sumber_url'];

    protected $casts = ['terbit' => 'boolean'];
}
