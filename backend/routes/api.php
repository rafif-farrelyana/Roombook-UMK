<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes (Autentikasi & Registrasi Mahasiswa / ORMAWA)
|--------------------------------------------------------------------------
| Dilindungi oleh rate limiter untuk mencegah brute-force dan spam pendaftaran.
*/
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

/*
|--------------------------------------------------------------------------
| Protected Routes (Memerlukan Bearer Token Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    // Manajemen Sesi Pengguna
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Endpoint Terproteksi Uji Pembatasan Hak Akses Peran:
    // 1. Khusus Admin Sarpras Fakultas (auth:sanctum + role:admin)
    Route::get('/admin/ping', function () {
        return response()->json([
            'success' => true,
            'message' => 'Pong! Anda terautentikasi dan memiliki hak akses sebagai Admin Sarpras Fakultas.',
            'data' => [
                'scope' => 'admin_sarpras',
                'timestamp' => now()->toIso8601String(),
            ],
        ]);
    })->middleware('role:admin');

    // 2. Khusus Pemohon Ruangan: Mahasiswa atau ORMAWA (auth:sanctum + role:mahasiswa,ormawa)
    Route::get('/pemohon/ping', function () {
        return response()->json([
            'success' => true,
            'message' => 'Pong! Anda terautentikasi dan memiliki hak akses sebagai Pemohon (Mahasiswa/ORMAWA).',
            'data' => [
                'scope' => 'pemohon_ruangan',
                'timestamp' => now()->toIso8601String(),
            ],
        ]);
    })->middleware('role:mahasiswa,ormawa');
});
