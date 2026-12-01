<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Program extends Model
{
    protected $table = 'program';
    protected $guarded = [];

    public function tugas()
    {
        return $this->hasMany(TugasProgram::class)->orderBy('hari');
    }
}