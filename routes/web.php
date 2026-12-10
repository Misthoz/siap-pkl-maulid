<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\KuotaController as AdminKuotaController;
use App\Http\Controllers\Admin\PengajuanController as AdminPengajuanController;
use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\Auth\AdminPasswordController;
use App\Http\Controllers\Auth\PesertaAuthController;
use App\Http\Controllers\BerkasDownloadController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Peserta\BidangController as PesertaBidangController;
use App\Http\Controllers\Peserta\PengajuanController as PesertaPengajuanController;
use App\Http\Controllers\SuperAdmin\AdminAccountController;
use App\Http\Controllers\SuperAdmin\AktivitasController;
use App\Http\Controllers\SuperAdmin\AuditLogController;
use App\Http\Controllers\SuperAdmin\BidangController as SuperAdminBidangController;
use App\Http\Controllers\SuperAdmin\LaporanController;
use Illuminate\Support\Facades\Route;

// Halaman Publik SIAP PKL Disperkim Kota Samarinda
Route::get('/', [HomeController::class, 'index'])->name('home');

// KF-01: Halaman Login Peserta (Google OAuth) & Halaman Login Internal Admin/Super Admin
Route::get('/login', [PesertaAuthController::class, 'showLogin'])->name('login');
Route::get('/auth/google/redirect', [PesertaAuthController::class, 'redirectToGoogle'])
    ->middleware('throttle:oauth-google')
    ->name('auth.google.redirect');
Route::get('/auth/google/callback', [PesertaAuthController::class, 'handleGoogleCallback'])
    ->middleware('throttle:oauth-google')
    ->name('auth.google.callback');

Route::get('/admin/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->name('admin.login.store');

Route::post('/logout', [PesertaAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// KF-05 & KF-10: Akses berkas pendaftaran secara aman
Route::get('/berkas/{berkas}', [BerkasDownloadController::class, 'show'])
    ->middleware(['auth', 'active', 'throttle:berkas-download'])
    ->name('berkas.show');

// Portal Peserta PKL (KF-02 s/d KF-06)
Route::prefix('peserta')
    ->name('peserta.')
    ->middleware(['auth', 'active', 'role:peserta'])
    ->group(function () {
        Route::get('/bidang', [PesertaBidangController::class, 'index'])->name('bidang.index');
        Route::get('/daftar', [PesertaPengajuanController::class, 'create'])->name('pengajuan.create');
        Route::post('/daftar', [PesertaPengajuanController::class, 'store'])
            ->middleware('throttle:pengajuan-submit')
            ->name('pengajuan.store');
        Route::get('/riwayat', [PesertaPengajuanController::class, 'index'])->name('riwayat.index');
        Route::get('/riwayat/{pengajuan}', [PesertaPengajuanController::class, 'show'])->name('riwayat.show');
        Route::patch('/riwayat/{pengajuan}/berkas/{berkas}', [PesertaPengajuanController::class, 'replaceBerkas'])
            ->middleware('throttle:pengajuan-submit')
            ->name('riwayat.berkas.replace');
        Route::patch('/riwayat/{pengajuan}/batalkan', [PesertaPengajuanController::class, 'cancel'])
            ->name('riwayat.cancel');
    });

// Panel Admin Instansi & Super Admin (KF-07 s/d KF-11)
Route::prefix('admin')
    ->middleware(['auth', 'active', 'role:admin_instansi,super_admin'])
    ->group(function () {
        Route::get('/', fn () => redirect()->route('admin.dashboard'));
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('/password', [AdminPasswordController::class, 'edit'])->name('admin.password.edit');
        Route::put('/password', [AdminPasswordController::class, 'update'])
            ->middleware('throttle:admin-password')
            ->name('admin.password.update');

        Route::get('/pengajuan', [AdminPengajuanController::class, 'index'])->name('admin.pengajuan.index');
        Route::get('/pengajuan/{pengajuan}', [AdminPengajuanController::class, 'show'])->name('admin.pengajuan.show');
        Route::patch('/pengajuan/{pengajuan}/status', [AdminPengajuanController::class, 'updateStatus'])->name('admin.pengajuan.status');
        Route::patch('/pengajuan/{pengajuan}/pindah-bidang', [AdminPengajuanController::class, 'moveBidang'])->name('admin.pengajuan.move-bidang');
        Route::patch('/berkas/{berkas}/verifikasi', [AdminPengajuanController::class, 'verifyBerkas'])->name('admin.berkas.verify');

        Route::get('/kuota', [AdminKuotaController::class, 'index'])->name('admin.kuota.index');
        Route::patch('/kuota/{bidang}', [AdminKuotaController::class, 'update'])->name('admin.kuota.update');
    });

// Fitur Khusus Super Admin (KF-12 s/d KF-17 + Laporan)
Route::prefix('admin')
    ->name('superadmin.')
    ->middleware(['auth', 'active', 'role:super_admin'])
    ->group(function () {
        Route::get('/aktivitas', [AktivitasController::class, 'index'])->name('aktivitas.index');

        Route::get('/kelola-bidang', [SuperAdminBidangController::class, 'index'])->name('bidang.index');
        Route::get('/kelola-bidang/buat', [SuperAdminBidangController::class, 'create'])->name('bidang.create');
        Route::post('/kelola-bidang', [SuperAdminBidangController::class, 'store'])->name('bidang.store');
        Route::get('/kelola-bidang/{bidang}/edit', [SuperAdminBidangController::class, 'edit'])->name('bidang.edit');
        Route::put('/kelola-bidang/{bidang}', [SuperAdminBidangController::class, 'update'])->name('bidang.update');
        Route::delete('/kelola-bidang/{bidang}', [SuperAdminBidangController::class, 'destroy'])->name('bidang.destroy');

        Route::get('/kelola-akun', [AdminAccountController::class, 'index'])->name('akun.index');
        Route::get('/kelola-akun/buat', [AdminAccountController::class, 'create'])->name('akun.create');
        Route::post('/kelola-akun', [AdminAccountController::class, 'store'])->name('akun.store');
        Route::get('/kelola-akun/{user}/edit', [AdminAccountController::class, 'edit'])->name('akun.edit');
        Route::put('/kelola-akun/{user}', [AdminAccountController::class, 'update'])->name('akun.update');
        Route::get('/riwayat-akun', [AdminAccountController::class, 'histories'])->name('akun.riwayat');

        Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit-log.index');

        Route::get('/hak-akses', [AdminAccountController::class, 'hakAkses'])->name('hak-akses.index');
        Route::patch('/hak-akses/{user}', [AdminAccountController::class, 'updateRole'])->name('hak-akses.update');

        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/export', [LaporanController::class, 'exportCsv'])->name('laporan.export');
    });
