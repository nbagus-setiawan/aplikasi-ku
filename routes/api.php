<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\NotifikasiController;
use App\Models\Pengaturan;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Info dasar aplikasi (publik non-sensitif)
    Route::get('/app-info', function () {
        $pengaturans = Pengaturan::getAllKeyValues();

        return response()->json([
            'success' => true,
            'nama_situs' => $pengaturans['nama_situs'] ?? 'SAP | SEKRETARIS AL-FALAH PUTRA',
            'kode_lembaga' => $pengaturans['kode_lembaga'] ?? 'AF-PA',
            'api_version' => 'v1',
        ]);
    })->name('api.v1.app-info');

    // Autentikasi Sekretaris (Pendaftaran publik dinonaktifkan)
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:15,1')
        ->name('api.v1.auth.login');

    // Rute terproteksi Laravel Sanctum
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('api.v1.auth.logout');
        Route::get('/auth/me', [AuthController::class, 'me'])->name('api.v1.auth.me');
        Route::put('/auth/profile', [AuthController::class, 'updateProfile'])->name('api.v1.auth.profile');
        Route::put('/auth/password', [AuthController::class, 'updatePassword'])->name('api.v1.auth.password');

        // Dashboard & Ringkasan Modul
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('api.v1.dashboard');

        // Notifikasi Sekretaris
        Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('api.v1.notifikasi.index');
        Route::patch('/notifikasi/{notifikasi}/baca', [NotifikasiController::class, 'markAsRead'])->name('api.v1.notifikasi.baca');
        Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'markAllRead'])->name('api.v1.notifikasi.baca-semua');
        Route::delete('/notifikasi/{notifikasi}', [NotifikasiController::class, 'destroy'])->name('api.v1.notifikasi.destroy');
        Route::post('/notifikasi/hapus-banyak', [NotifikasiController::class, 'destroyBatch'])->name('api.v1.notifikasi.hapus-banyak');
        Route::post('/notifikasi/hapus-semua', [NotifikasiController::class, 'destroyAll'])->name('api.v1.notifikasi.hapus-semua');
    });
});
