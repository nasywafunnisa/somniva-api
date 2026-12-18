# Somniva API

Backend aplikasi Somniva (pelacak dan program tidur) untuk sisi pengguna.
Dibangun dengan Laravel dan autentikasi token Laravel Sanctum.

## Kebutuhan

- PHP 8.3 atau lebih baru, Composer
- MySQL (misalnya lewat Laragon)

## Cara memasang

```bash
composer install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
```

Buat database kosong bernama `somniva`, lalu sesuaikan `DB_*` di `.env`. Setelah itu:

```bash
php artisan migrate
php artisan serve
```

API berjalan di `http://127.0.0.1:8000/api`.

## Konfigurasi penting (`.env`)

| Kunci                  | Keterangan                                                                                                                   |
| ---------------------- | ---------------------------------------------------------------------------------------------------------------------------- |
| `APP_ENV`              | `local` untuk pengembangan. Di produksi wajib `production` (menonaktifkan kode uji lupa sandi dan endpoint demo)             |
| `APP_DEBUG`            | `true` hanya untuk pengembangan; produksi `false`                                                                            |
| `APP_TIMEZONE`         | `Asia/Jakarta` (dipakai untuk "hari ini" pada jurnal dan program)                                                            |
| `CORS_ALLOWED_ORIGINS` | Alamat web yang boleh memanggil API dari peramban, dipisah koma. Kosong = tidak ada asal luar. Aplikasi HP tidak terpengaruh |
| `MAIL_MAILER`          | `log`: email reset sandi ditulis ke `storage/logs/laravel.log`                                                               |

## Menjalankan tes

```bash
php artisan test
```

Tes memakai database SQLite di memori, sehingga database `somniva` tidak tersentuh.

## Menjalankan untuk aplikasi di HP

```bash
php artisan serve --host=0.0.0.0
```

Lalu di proyek Flutter: `flutter run -d ID_PERANGKAT --dart-define=API_URL=http://IP_LAPTOP:8000/api`.
HP dan laptop harus di jaringan yang sama, dan firewall perlu mengizinkan port 8000.

## Data demo

```bash
php artisan db:seed --class=JurnalContohSeeder
```

Membuat akun `demo@somniva.test` (kata sandi `rahasia123`) dengan 14 hari catatan tidur,
sehingga grafik, skor, dan kartu Pola & Korelasi langsung terisi. Aman dijalankan berulang.
Hanya berjalan di `APP_ENV=local` atau `testing`; di lingkungan lain seeder ini dilewati.

## Autentikasi

Kirim header berikut pada setiap permintaan:

```
Accept: application/json
Authorization: Bearer <token>   (untuk rute privat)
```

Token didapat dari `/register` atau `/login` dan berlaku 30 hari.
Percobaan login dibatasi 5 per menit per kombinasi email dan IP; daftar 10 per menit per IP (balasan 429).

## Endpoint

Awalan semua rute: `/api`.

### Publik

| Metode | Rute           | Fungsi                                                                       |
| ------ | -------------- | ---------------------------------------------------------------------------- |
| POST   | `/register`    | Daftar akun (`nama`, `email`, `password`, `target_tidur_jam` opsional 7/8/9) |
| POST   | `/login`       | Masuk (`email`, `password`)                                                  |
| POST   | `/lupa-sandi`  | Kirim kode reset 6 digit ke email                                            |
| POST   | `/cek-kode`    | Periksa kode reset                                                           |
| POST   | `/reset-sandi` | Atur kata sandi baru memakai kode                                            |

### Privat (butuh token)

| Metode | Rute                 | Fungsi                                                                                                                                 |
| ------ | -------------------- | -------------------------------------------------------------------------------------------------------------------------------------- |
| GET    | `/me`                | Data pengguna yang sedang login                                                                                                        |
| POST   | `/logout`            | Cabut token yang sedang dipakai                                                                                                        |
| GET    | `/jurnal`            | Semua catatan tidur milik sendiri                                                                                                      |
| POST   | `/jurnal`            | Bila izin simpan_riwayat mati, catatan tidak disimpan (jawaban memuat tersimpan: false)                                                |
| DELETE | `/jurnal`            | Hapus semua catatan milik sendiri                                                                                                      |
| PUT    | `/profil`            | Ubah nama, email, target tidur, jam bangun                                                                                             |
| GET    | `/privasi`           | Lihat izin privasi                                                                                                                     |
| PUT    | `/privasi`           | Ubah izin privasi (boleh sebagian)                                                                                                     |
| PUT    | `/akun/sandi`        | Ganti kata sandi (`password_lama`, `password_baru`, `password_baru_confirmation`; minimal 8 karakter). Token di perangkat lain dicabut |
| DELETE | `/akun`              | Hapus akun beserta semua datanya (wajib kirim `password`)                                                                              |
| GET    | `/program`           | Status program 14 hari                                                                                                                 |
| POST   | `/program/mulai`     | Mulai ulang program                                                                                                                    |
| PUT    | `/program/centang`   | Centang atau batalkan tugas hari ini                                                                                                   |
| POST   | `/program/maju-demo` | Khusus demo; hanya `APP_ENV=local` (selain itu 404)                                                                                    |
| GET    | `/pengingat`         | Pengaturan pengingat tersimpan (`data` null bila belum pernah disimpan)                                                                |
| PUT    | `/pengingat`         | Simpan pengaturan pengingat (jam tidur/bangun, wind-down, alarm, 7 hari)                                                               |

Kesalahan validasi mengembalikan status 422 dengan bentuk `{ "message": "...", "errors": { "field": ["..."] } }`.

## Struktur kode

- `app/Http/Controllers`: pengatur permintaan dan respons (tipis)
- `app/Http/Requests`: aturan validasi (FormRequest)
- `app/Http/Resources`: bentuk data yang dikirim ke aplikasi
- `app/Services`: aturan bisnis (misalnya program 14 hari)
- `tests/Feature`: tes otomatis untuk setiap endpoint

Daftar cek untuk pemasangan di server ada di `docs/produksi.md`.
