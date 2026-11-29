<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\QueueController;
use Illuminate\Support\Facades\Route;

// Publik: daftar poli & detail poli (papan antrian hari ini).
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/poli/{poli}', [HomeController::class, 'show'])->name('poli.show');

// Auth.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    // Ambil nomor antrian hanya untuk pasien — ditegakkan di middleware, bukan cuma di UI.
    Route::middleware('role:pasien')->group(function () {
        Route::get('/poli/{poli}/antrian', [QueueController::class, 'create'])->name('antrian.ambil');
        Route::post('/poli/{poli}/antrian', [QueueController::class, 'store'])->name('antrian.store');
    });
    Route::get('/antrian-saya', [QueueController::class, 'mine'])->name('antrian.saya');
    Route::post('/antrian/{antrian}/batal', [QueueController::class, 'cancelMine'])->name('antrian.batalSaya');

    // Petugas & admin: papan antrian, panggil, ubah status.
    Route::middleware('role:petugas,admin')->group(function () {
        Route::get('/petugas/antrian', [QueueController::class, 'board'])->name('petugas.board');
        Route::post('/petugas/poli/{poli}/panggil', [QueueController::class, 'panggilBerikutnya'])->name('petugas.panggil');
        Route::post('/petugas/antrian/{antrian}/status', [QueueController::class, 'ubahStatus'])->name('petugas.status');
    });

    // Admin.
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/poli', [AdminController::class, 'poliIndex'])->name('poli');
        Route::post('/poli', [AdminController::class, 'poliStore'])->name('poli.store');
        Route::post('/poli/{poli}/toggle', [AdminController::class, 'poliToggle'])->name('poli.toggle');
        Route::get('/dokter', [AdminController::class, 'dokterIndex'])->name('dokter');
        Route::post('/dokter', [AdminController::class, 'dokterStore'])->name('dokter.store');
        Route::post('/dokter/{dokter}/toggle', [AdminController::class, 'dokterToggle'])->name('dokter.toggle');
        Route::get('/pengguna', [AdminController::class, 'users'])->name('users');
        Route::post('/pengguna/{user}/toggle-aktif', [AdminController::class, 'toggleUserActive'])->name('users.toggle');
        Route::post('/pengguna/{user}/ubah-peran', [AdminController::class, 'changeRole'])->name('users.changeRole');
        Route::get('/audit', [AdminController::class, 'auditLogs'])->name('audit');
    });
});
