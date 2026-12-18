<?php

namespace App\Http\Requests;

/** Validasi reset kata sandi: sama dengan cek kode, ditambah kata sandi baru. */
class ResetSandiRequest extends CekKodeRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'password' => ['required', 'string', 'min:8'],
        ]);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ];
    }
}
