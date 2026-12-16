<?php

namespace Database\Seeders;

use App\Models\JurnalTidur;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Akun demo dengan 14 hari catatan tidur yang bervariasi, supaya semua kartu
 * Pola & Korelasi, grafik, dan skor langsung terisi. Aman dijalankan berulang
 * (catatan per tanggal diperbarui, tidak ditambah).
 *
 * Masuk dengan: demo@somniva.test / rahasia123
 */
class JurnalContohSeeder extends Seeder
{
    public function run(): void
    {
                // Akun demo punya kata sandi yang diketahui umum, jadi hanya boleh dibuat
        // di lingkungan lokal dan tes (daftar izin, bukan daftar larangan, supaya
        // lingkungan lain seperti staging ikut terlindungi).
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('Seeder demo hanya berjalan di lingkungan local atau testing.');

            return;
        }

                // updateOrCreate: kata sandi demo disetel ulang tiap seeder dijalankan,
        // sehingga akun lama yang sudah ada ikut seragam dengan README.
        $user = User::updateOrCreate(
            ['email' => 'demo@somniva.test'],
            ['name' => 'Akun Demo', 'password' => 'rahasia123', 'target_tidur_jam' => 8]
        );
        
        // Pola berulang tiap 7 hari agar tiap kelompok perbandingan punya >= 2 catatan.
        $jamTidur = ['22:30', '23:15', '00:10', '22:45', '23:40', '23:00', '00:30'];
        $gadget = [20, 75, 45, 90, 15, 60, 30];
        $stres = [1, 2, 4, 5, 3, 2, 4];
        $suasana = ['Tenang', 'Cemas', 'Semangat', 'Biasa', 'Cemas', 'Tenang', 'Cemas'];

        for ($i = 0; $i < 14; $i++) {
            $tanggal = now()->subDays(13 - $i)->toDateString();
            $kafein = [2, 1, 0][$i % 3];

            JurnalTidur::updateOrCreate(
                ['user_id' => $user->id, 'tanggal' => $tanggal],
                [
                    'jam_tidur' => $jamTidur[$i % 7],
                    'jam_bangun' => $i % 2 === 0 ? '06:30' : '07:00',
                    'suasana' => $suasana[$i % 7],
                    'stres' => $stres[$i % 7],
                    'kafein' => $kafein,
                    // Kafein 2 cangkir diminum sore (16:30), 1 cangkir pagi.
                    'kafein_terakhir' => match ($kafein) {
                        2 => '16:30',
                        1 => '10:00',
                        default => null,
                    },
                    'aktif' => $i % 2 === 0,
                    'gadget_menit' => $gadget[$i % 7],
                ]
            );
        }
    }
}
