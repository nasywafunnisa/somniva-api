<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/** Aturan validasi untuk pendaftaran akun baru. */
class DaftarRequest extends FormRequest
{
    /** Endpoint publik, jadi siapa pun boleh mencoba mendaftar. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'target_tidur_jam' => ['nullable', 'integer', 'in:7,8,9'],
        ];
    }
}
