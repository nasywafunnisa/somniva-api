<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

/**
 * Aturan untuk mengganti kata sandi: pengguna wajib memasukkan kata sandi
 * lamanya, dan kata sandi baru minimal 8 karakter, berbeda dari yang lama,
 * serta dikonfirmasi dua kali.
 */
class GantiSandiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'password_lama' => [
                'required',
                'string',
                // Mencegah orang lain yang memegang perangkat yang sedang login
                // mengambil alih akun dengan mengganti kata sandinya.
                function (string $atribut, mixed $nilai, \Closure $gagal) {
                    if (! Hash::check((string) $nilai, $this->user()->password)) {
                        $gagal('Kata sandi lama belum cocok.');
                    }
                },
            ],
            'password_baru' => ['required', 'string', 'min:8', 'different:password_lama', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'password_lama.required' => 'Kata sandi lama wajib diisi.',
            'password_baru.required' => 'Kata sandi baru wajib diisi.',
            'password_baru.min' => 'Kata sandi baru minimal 8 karakter.',
            'password_baru.different' => 'Kata sandi baru harus berbeda dari yang lama.',
            'password_baru.confirmed' => 'Konfirmasi kata sandi baru belum sama.',
        ];
    }
}
