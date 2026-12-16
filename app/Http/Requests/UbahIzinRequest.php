<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Aturan validasi untuk izin privasi; boleh mengirim sebagian saja. */
class UbahIzinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'simpan_riwayat' => ['sometimes', 'boolean'],
            'analisis_korelasi' => ['sometimes', 'boolean'],
            'rekomendasi_pribadi' => ['sometimes', 'boolean'],
        ];
    }
}
