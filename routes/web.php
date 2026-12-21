<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\HasilSawController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\PenilaianController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::view('/reset-password', 'auth.reset-password');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/forgot-password', [AuthController::class, 'lupaPassword'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::view('/dashboard', 'dashboard.index');
    Route::view('/dashboard/data-mahasiswa', 'dashboard.data-mahasiswa');
    Route::view('/dashboard/penilaian-mahasiswa', 'dashboard.penilaian-mahasiswa');
    Route::view('/dashboard/tambah-jadwal', 'dashboard.tambah-jadwal');
    Route::view('/dashboard/ubah-email', 'dashboard.ubah-email');
    Route::view('/ubah-password', 'ubah-password');

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/change-password', [AuthController::class, 'ubahPassword']);
    Route::post('/change-email', [AuthController::class, 'ubahEmail']);

    Route::controller(MahasiswaController::class)->prefix('mahasiswa')->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::post('/import', 'import');
        Route::put('/{npm}', 'update');
        Route::delete('/{npm}', 'destroy');
    });

    Route::controller(PenilaianController::class)->prefix('penilaian')->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::post('/import', 'import');
        Route::put('/{npm}', 'update');
        Route::delete('/{npm}', 'destroy');
    });

    Route::controller(HasilSawController::class)->prefix('hasil-saw')->group(function () {
        Route::get('/', 'index');
        Route::get('/export', 'ekspor');
        Route::post('/calculate', 'hitung');
        Route::post('/send-warning/{npm}', 'kirimPeringatan');
    });

    Route::controller(JadwalController::class)->prefix('jadwal')->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::delete('/{id}', 'destroy');
    });
});
