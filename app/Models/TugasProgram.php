<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TugasProgram extends Model
{
    protected $table = 'tugas_program';

    protected $fillable = ['program_id', 'hari', 'teks'];
}
