<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Program extends Model
{
    protected $table = 'program';
    protected $guarded = [];

    public function tugas(): HasMany
    {
        return $this->hasMany(TugasProgram::class)->orderBy('hari');
    }
}