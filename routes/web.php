<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfilController;

// Otomatis ke halaman login
Route::get('/', function () {
    return redirect('/login');
});

// ==========================================
// ROUTE AUTENTIKASI (Hanya untuk tamu / belum login)
// ==========================================
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    // Lupa password lewat email
    Route::get('/lupa-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/lupa-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

// ==========================================
// ROUTE SISTEM (Wajib Login)
// ==========================================
Route::middleware('auth')->group(function () {
    Route::get('/logout', [AuthController::class, 'logout'])->name('logout');

    // --- PROFIL (semua yang login: pegawai maupun admin) ---
    Route::get('/profil', [ProfilController::class, 'index'])->name('profil');
    Route::post('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::post('/profil/foto', [ProfilController::class, 'uploadFoto'])->name('profil.foto');
    Route::delete('/profil/foto', [ProfilController::class, 'hapusFoto'])->name('profil.foto.hapus');
    Route::post('/profil/password', [ProfilController::class, 'gantiPassword'])->name('profil.password');

    // --- KHUSUS PEGAWAI / USER ---
    Route::get('/pegawai', [DashboardController::class, 'pegawai'])->name('pegawai.dashboard');
    
    // Rute Tambah, Pinjam, dan Kembali
    Route::post('/pegawai/upload', [DashboardController::class, 'upload'])->name('arsip.upload');
    Route::post('/pegawai/pinjam/{id}', [DashboardController::class, 'pinjam'])->name('pegawai.pinjam');
    Route::post('/pegawai/kembali/{id}', [DashboardController::class, 'kembalikan'])->name('pegawai.kembali');
    
    // Rute Edit, Delete, dan View
    Route::post('/pegawai/edit/{id}', [DashboardController::class, 'update'])->name('arsip.update');
    Route::delete('/pegawai/delete/{id}', [DashboardController::class, 'destroy'])->name('arsip.delete');
    Route::get('/pegawai/view-arsip/{id}', [DashboardController::class, 'viewFile'])->name('arsip.view');
    Route::get('/pegawai/download-arsip/{id}', [DashboardController::class, 'download'])->name('arsip.download');

    // Rute Sistem Approval (Telah dipindahkan ke dalam zona wajib login)
    Route::get('/pegawai/pengajuan', [DashboardController::class, 'daftarPengajuan'])->name('pegawai.pengajuan');
    Route::get('/pegawai/riwayat', [DashboardController::class, 'riwayat'])->name('pegawai.riwayat');
    Route::get('/pegawai/riwayat-saya', [DashboardController::class, 'riwayatSaya'])->name('pegawai.riwayat_saya');
    Route::post('/pegawai/approve/{id}', [DashboardController::class, 'approvePinjam']);
    Route::post('/pegawai/reject/{id}', [DashboardController::class, 'rejectPinjam']);

    // --- KHUSUS ADMIN ---
    Route::get('/admin', [DashboardController::class, 'admin'])->name('admin.dashboard');
    // CRUD akun pengguna
    Route::post('/admin/tambah_user', [DashboardController::class, 'storeUser'])->name('admin.store_user');
    Route::put('/admin/user/{id}', [DashboardController::class, 'updateUser'])->name('admin.update_user');
    Route::delete('/admin/user/{id}', [DashboardController::class, 'deleteUser'])->name('admin.delete_user');
    // CRUD PBT memakai rute yang sama dengan Seksi 1: arsip.upload, arsip.update, arsip.delete, arsip.view
});
Route::post('/pbt/ocr', \App\Http\Controllers\OcrController::class)->middleware(['auth','throttle:10,1']);

Route::post('/chatbot', \App\Http\Controllers\ChatbotController::class)->middleware(['auth','throttle:20,1']);
