<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProgramPengguna extends Model
{
    protected $table = 'program_pengguna';

    protected $fillable = ['user_id', 'mulai', 'centang'];

    protected $casts = [
        'mulai' => 'date',
        'centang' => 'array',
    ];
}
