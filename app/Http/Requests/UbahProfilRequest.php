<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Aturan validasi untuk mengubah nama, email, target tidur, dan jam bangun. */
class UbahProfilRequest extends FormRequest
{
    /** Rute ini sudah dilindungi auth:sanctum, jadi cukup izinkan. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            // Email boleh sama dengan email akun ini sendiri, tapi tidak dengan akun lain.
            'email' => [
                'required', 'email', 'max:150',
                Rule::unique('users', 'email')->ignore($this->user()->id),
            ],
            'target_tidur_jam' => ['required', 'integer', 'between:4,12'],
            'jam_bangun' => ['required', 'date_format:H:i'],
        ];
    }
}
