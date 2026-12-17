<?php

namespace App\Http\Requests;

use App\Services\ResetSandiService;
use Illuminate\Foundation\Http\FormRequest;

/** Validasi pengecekan kode reset kata sandi. */
class CekKodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'kode' => ['required', 'digits:'.ResetSandiService::PANJANG_KODE],
        ];
    }
}
