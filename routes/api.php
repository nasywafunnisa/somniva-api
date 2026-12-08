<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\LupaSandiController;
use App\Http\Controllers\Api\Admin\ArtikelAdminController;
use App\Http\Controllers\Api\Admin\PenggunaAdminController;
use App\Http\Controllers\Api\Admin\ProgramAdminController;
use App\Http\Controllers\Api\Admin\StatistikAdminController;
use App\Http\Controllers\Api\StatusController;
use App\Http\Controllers\Api\Admin\PengaturanAdminController;

// Publik (tanpa token)
Route::post('/register', [AuthController::class, 'daftar'])->middleware('throttle:10,1');
Route::post('/login', [AuthController::class, 'masuk'])->middleware('throttle:10,1');
Route::get('/status', StatusController::class)->middleware('throttle:60,1');
Route::post('/lupa-sandi', [LupaSandiController::class, 'kirimKode'])->middleware('throttle:5,1');
Route::post('/cek-kode', [LupaSandiController::class, 'cekKode'])->middleware('throttle:10,1');
Route::post('/reset-sandi', [LupaSandiController::class, 'reset'])->middleware('throttle:10,1');

// Perlu token Sanctum
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'saya']);
    Route::post('/logout', [AuthController::class, 'keluar']);
});

Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
    Route::get('/pengguna', [PenggunaAdminController::class, 'index']);
    Route::patch('/pengguna/{user}/status', [PenggunaAdminController::class, 'ubahStatus']);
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