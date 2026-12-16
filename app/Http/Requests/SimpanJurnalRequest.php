<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Aturan validasi untuk menyimpan satu catatan tidur. */
class SimpanJurnalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'jam_tidur' => ['required', 'date_format:H:i'],
            'jam_bangun' => ['required', 'date_format:H:i'],
            'suasana' => ['required', 'in:Cemas,Biasa,Tenang,Semangat'],
            'stres' => ['required', 'integer', 'between:1,5'],
            'kafein' => ['required', 'integer', 'between:0,8'],
            'kafein_terakhir' => ['nullable', 'date_format:H:i'],
            'aktif' => ['required', 'boolean'],
            'gadget_menit' => ['required', 'integer', 'between:0,600'],
        ];
    }

    /** Tanggal catatan; kalau tidak dikirim dipakai hari ini (zona waktu aplikasi). */
    public function tanggalCatatan(): string
    {
        return $this->validated('tanggal') ?? now()->toDateString();
    }

    /**
     * Isian catatan yang siap disimpan (tanpa tanggal). Aturan bisnis:
     * tidak minum kafein berarti tidak ada jam kafein terakhir.
     */
    public function isianCatatan(): array
    {
        $data = $this->validated();

        return [
            'jam_tidur' => $data['jam_tidur'],
            'jam_bangun' => $data['jam_bangun'],
            'suasana' => $data['suasana'],
            'stres' => $data['stres'],
            'kafein' => $data['kafein'],
            'kafein_terakhir' => $data['kafein'] > 0
                ? ($data['kafein_terakhir'] ?? null)
                : null,
            'aktif' => $data['aktif'],
            'gadget_menit' => $data['gadget_menit'],
        ];
    }
}
