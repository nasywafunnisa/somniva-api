<?php

use App\Http\Controllers\Api\Admin\ArtikelAdminController;
use App\Http\Controllers\Api\Admin\PengaturanAdminController;
use App\Http\Controllers\Api\Admin\PenggunaAdminController;
use App\Http\Controllers\Api\Admin\ProgramAdminController;
use App\Http\Controllers\Api\Admin\StatistikAdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\LupaSandiController;
use App\Http\Controllers\Api\StatusController;
use App\Http\Controllers\JurnalController;
use App\Http\Controllers\PengingatController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\ProgramController;
use App\Http\Middleware\PastikanPendaftaranBuka;
use Illuminate\Support\Facades\Route;

// Publik (tanpa token)
Route::post('/register', [AuthController::class, 'daftar'])->middleware(['throttle:daftar', PastikanPendaftaranBuka::class]);
Route::post('/login', [AuthController::class, 'masuk'])->middleware('throttle:login');
Route::get('/status', StatusController::class)->middleware('throttle:60,1');
Route::post('/lupa-sandi', [LupaSandiController::class, 'kirimKode'])->middleware('throttle:5,1');
Route::post('/cek-kode', [LupaSandiController::class, 'cekKode'])->middleware('throttle:10,1');
Route::post('/reset-sandi', [LupaSandiController::class, 'reset'])->middleware('throttle:10,1');

// Perlu token Sanctum
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'saya']);
    Route::post('/logout', [AuthController::class, 'keluar']);
    Route::get('/jurnal', [JurnalController::class, 'daftar']);
    Route::post('/jurnal', [JurnalController::class, 'simpan']);
    Route::delete('/jurnal', [JurnalController::class, 'hapusSemua']);
    Route::put('/profil', [ProfilController::class, 'ubah']);
    Route::get('/privasi', [ProfilController::class, 'izin']);
    Route::put('/privasi', [ProfilController::class, 'ubahIzin']);
    Route::put('/akun/sandi', [ProfilController::class, 'gantiSandi'])->middleware('throttle:5,1');
    Route::delete('/akun', [ProfilController::class, 'hapusAkun'])->middleware('throttle:5,1');
    Route::get('/program', [ProgramController::class, 'tampil']);
    Route::post('/program/mulai', [ProgramController::class, 'mulaiUlang']);
    Route::put('/program/centang', [ProgramController::class, 'centang']);
    Route::post('/program/maju-demo', [ProgramController::class, 'majuDemo']);
    Route::get('/pengingat', [PengingatController::class, 'tampil']);
    Route::put('/pengingat', [PengingatController::class, 'ubah']);
});

// Khusus admin (token Sanctum + peran admin)
Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
    Route::get('/pengguna', [PenggunaAdminController::class, 'index']);
    Route::patch('/pengguna/{user}/status', [PenggunaAdminController::class, 'ubahStatus']);
    // Harus sebelum apiResource artikel, kalau tidak "impor" terbaca sebagai {artikel}.
    Route::post('/artikel/impor', [ArtikelAdminController::class, 'impor'])->middleware('throttle:20,1');
    Route::apiResource('artikel', ArtikelAdminController::class)->except('show');
    Route::apiResource('program', ProgramAdminController::class)->except('show');
    Route::post('/program/{program}/tugas', [ProgramAdminController::class, 'tambahTugas']);
    Route::put('/program/{program}/tugas/{hari}', [ProgramAdminController::class, 'ubahTugas']);
    Route::delete('/program/{program}/tugas/{hari}', [ProgramAdminController::class, 'hapusTugas']);
    Route::get('/statistik', [StatistikAdminController::class, 'index']);
    Route::get('/pengaturan', [PengaturanAdminController::class, 'index']);
    Route::patch('/pengaturan', [PengaturanAdminController::class, 'update']);
});
