<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

/** Aturan untuk menghapus akun: pengguna wajib memasukkan kata sandinya lagi. */
class HapusAkunRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'password' => [
                'required',
                'string',
                // Mencegah penghapusan oleh orang lain yang memegang perangkat yang sedang login.
                function (string $atribut, mixed $nilai, \Closure $gagal) {
                    if (! Hash::check((string) $nilai, $this->user()->password)) {
                        $gagal('Kata sandi belum cocok.');
                    }
                },
            ],
        ];
    }
}
