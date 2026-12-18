# Daftar cek konfigurasi production (somniva-api)

Dipakai sebelum API dipasang di server sungguhan. Lingkungan lokal tetap memakai `APP_ENV=local`.

## Isi `.env` di server

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://alamat-api-kamu
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=...
DB_DATABASE=...
DB_USERNAME=...        # akun khusus aplikasi, bukan root
DB_PASSWORD=...

CORS_ALLOWED_ORIGINS=https://alamat-web-kamu

MAIL_MAILER=smtp       # bukan "log" (lihat bagian email)
```

`APP_KEY` dibuat sekali dengan `php artisan key:generate` dan tidak dibagikan.

## Wajib dicek

- [ ] `APP_DEBUG=false` (kalau true, halaman galat membocorkan isi `.env` dan kode).
- [ ] `APP_ENV=production`. Dengan ini rute `POST /api/program/maju-demo` dan `kode_uji` pada lupa sandi mati.
- [ ] `.env` tidak ada di git: `git ls-files | findstr /R "^\.env$"` harus kosong.
- [ ] Akun database aplikasi hanya punya hak yang dibutuhkan.
- [ ] `CORS_ALLOWED_ORIGINS` berisi alamat web saja (tanpa `*`).
- [ ] HTTPS aktif; aplikasi HP memakai `API_URL` berawalan `https://`.
- [ ] `usesCleartextTraffic="true"` di `AndroidManifest.xml` dihapus untuk build rilis.
- [ ] Seeder demo (`JurnalContohSeeder`) tidak dijalankan di production.

## Perintah saat memasang

```
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan event:cache
```
