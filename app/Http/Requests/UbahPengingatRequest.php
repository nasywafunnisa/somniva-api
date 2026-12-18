<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Aturan validasi untuk menyimpan pengaturan pengingat. */
class UbahPengingatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tidur_menit' => ['required', 'integer', 'between:0,1439'],
            'bangun_menit' => ['required', 'integer', 'between:0,1439'],
            'wind_down' => ['required', 'boolean'],
            'pengingat_tidur' => ['required', 'boolean'],
            'alarm' => ['required', 'boolean'],
            // Tepat 7 nilai, Senin sampai Minggu.
            'hari' => ['required', 'array', 'size:7'],
            'hari.*' => ['boolean'],
        ];
    }
}
