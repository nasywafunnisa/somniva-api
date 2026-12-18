<?php

namespace App\Http\Requests;

use App\Services\ProgramHarian;
use Illuminate\Foundation\Http\FormRequest;

/** Aturan validasi untuk mencentang satu tugas program. */
class CentangProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'hari' => ['required', 'integer', 'between:1,'.ProgramHarian::TOTAL],
            'tugas' => ['required', 'integer', 'between:0,2'],
            'dicentang' => ['required', 'boolean'],
        ];
    }
}
