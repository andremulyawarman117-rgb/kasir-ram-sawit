<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BonController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HargaController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\KategoriSortasiController;
use App\Http\Controllers\KendaraanController;
use App\Http\Controllers\KpiController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\NotaController;
use App\Http\Controllers\PemeriksaanController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PetaniController;
use App\Http\Controllers\RamController;
use App\Http\Controllers\SortasiController;
use App\Http\Controllers\TiketController;
use App\Http\Controllers\TutupKasController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Multi-ram (multi-tenant)
|   Satu instalasi dipakai banyak ram. Tiap ram punya data sendiri (petani, harga, tiket, nota, kas, bon,
|   pengguna, log audit, pengaturan) dan tidak bisa melihat / mengubah data ram lain: lihat App\Traits\PerRam.
|   superadmin  Admin platform: hanya membuat & mengelola ram (/admin/ram). Tidak melihat data transaksi ram.
|
| Pembagian peran di dalam satu ram (hanya 2 akun)
|   owner  Pemilik : harga, kategori sortasi, bon (setujui), review tutup kasir, master,
|                    laporan, KPI, pemeriksaan, log audit, pengguna, pengaturan.
|                    Bisa juga timbang & sortasi, tetapi TIDAK memegang kas.
|   kasir  Kasir   : timbang, sortasi, bayar, nota, ajukan bon, tutup kasir, petani, kendaraan.
|                    TIDAK bisa ubah harga, kategori, pengguna, laporan, atau membatalkan nota.
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.proses')->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // ---- Ganti password sendiri (semua peran) ----
    Route::get('akun', [AkunController::class, 'edit'])->name('akun.edit');
    Route::put('akun', [AkunController::class, 'update'])->name('akun.update');

    // ---- Admin platform: kelola daftar ram ----
    Route::middleware('role:superadmin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('ram', [RamController::class, 'index'])->name('ram.index');
        Route::get('ram/create', [RamController::class, 'create'])->name('ram.create');
        Route::post('ram', [RamController::class, 'store'])->name('ram.store');
        Route::get('ram/{ram}', [RamController::class, 'show'])->name('ram.show');
        Route::get('ram/{ram}/edit', [RamController::class, 'edit'])->name('ram.edit');
        Route::put('ram/{ram}', [RamController::class, 'update'])->name('ram.update');
        Route::put('ram/{ram}/users/{user}/password', [RamController::class, 'resetPassword'])->name('ram.password');
    });

    // ---- Semua halaman operasional ram (wajib punya ram aktif) ----
    Route::middleware('ram')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // ---- Tiket timbang ----
    Route::middleware('role:owner,kasir')->group(function () {
        Route::get('tiket/create', [TiketController::class, 'create'])->name('tiket.create');
        Route::post('tiket', [TiketController::class, 'store'])->name('tiket.store');
        Route::get('tiket/{tiket}/timbang', [TiketController::class, 'edit'])->name('tiket.edit');
        Route::put('tiket/{tiket}/timbang', [TiketController::class, 'update'])->name('tiket.update');
        Route::post('tiket/{tiket}/batal', [TiketController::class, 'batal'])->name('tiket.batal');
    });
    Route::middleware('role:owner,kasir')->group(function () {
        Route::get('tiket', [TiketController::class, 'index'])->name('tiket.index');
        Route::get('tiket/{tiket}', [TiketController::class, 'show'])->name('tiket.show');
    });

    // ---- Sortasi ----
    Route::middleware('role:owner,kasir')->group(function () {
        Route::get('sortasi', [SortasiController::class, 'index'])->name('sortasi.index');
        Route::get('sortasi/{tiket}', [SortasiController::class, 'form'])->name('sortasi.form');
        Route::post('sortasi/{tiket}', [SortasiController::class, 'store'])->name('sortasi.store');
    });

    // ---- Kasir (hanya kasir yang memegang uang) ----
    Route::middleware('role:kasir')->group(function () {
        Route::get('kasir', [KasirController::class, 'index'])->name('kasir.index');
        Route::get('kasir/{tiket}', [KasirController::class, 'form'])->name('kasir.form');
        Route::post('kasir/{tiket}', [KasirController::class, 'store'])->name('kasir.store');

        Route::post('tutup-kas', [TutupKasController::class, 'store'])->name('tutup.store');
    });

    // ---- Nota ----
    Route::middleware('role:owner,kasir')->group(function () {
        Route::get('nota', [NotaController::class, 'index'])->name('nota.index');
        Route::get('nota/{pembayaran}', [NotaController::class, 'show'])->name('nota.show');
        Route::get('nota/{pembayaran}/cetak', [NotaController::class, 'cetak'])->name('nota.cetak');
        Route::get('tutup-kas', [TutupKasController::class, 'index'])->name('tutup.index');
        Route::get('bon', [BonController::class, 'index'])->name('bon.index');
    });
    Route::post('nota/{pembayaran}/batal', [NotaController::class, 'batal'])->name('nota.batal')->middleware('role:owner');

    // ---- Bon ----
    Route::post('bon', [BonController::class, 'store'])->name('bon.store')->middleware('role:kasir');
    Route::post('bon/{bon}/proses', [BonController::class, 'proses'])->name('bon.proses')->middleware('role:owner');

    // ---- Review tutup kasir (pemilik) ----
    Route::post('tutup-kas/{tutup}/review', [TutupKasController::class, 'review'])->name('tutup.review')->middleware('role:owner');

    // ---- Master data ----
    Route::middleware('role:owner,kasir')->group(function () {
        Route::get('petani', [PetaniController::class, 'index'])->name('petani.index');
        Route::get('petani/create', [PetaniController::class, 'create'])->name('petani.create');
        Route::post('petani', [PetaniController::class, 'store'])->name('petani.store');
        Route::get('petani/{petani}', [PetaniController::class, 'show'])->name('petani.show');
        Route::get('petani/{petani}/edit', [PetaniController::class, 'edit'])->name('petani.edit');
        Route::put('petani/{petani}', [PetaniController::class, 'update'])->name('petani.update');

        Route::get('kendaraan', [KendaraanController::class, 'index'])->name('kendaraan.index');
        Route::post('kendaraan', [KendaraanController::class, 'store'])->name('kendaraan.store');
    });
    Route::delete('kendaraan/{kendaraan}', [KendaraanController::class, 'destroy'])->name('kendaraan.destroy')->middleware('role:owner,kasir');

    // ---- Khusus pemilik ----
    Route::middleware('role:owner')->group(function () {
        Route::get('harga', [HargaController::class, 'index'])->name('harga.index');
        Route::post('harga', [HargaController::class, 'store'])->name('harga.store');
        Route::post('harga/{harga}/buka', [HargaController::class, 'buka'])->name('harga.buka');

        Route::get('kategori', [KategoriSortasiController::class, 'index'])->name('kategori.index');
        Route::post('kategori', [KategoriSortasiController::class, 'store'])->name('kategori.store');
        Route::get('kategori/{kategori}/edit', [KategoriSortasiController::class, 'edit'])->name('kategori.edit');
        Route::put('kategori/{kategori}', [KategoriSortasiController::class, 'update'])->name('kategori.update');

        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');

        Route::get('pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::put('pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
    });

    // ---- Laporan, KPI, pemeriksaan, log audit ----
    Route::middleware('role:owner')->group(function () {
        Route::get('laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('kpi', [KpiController::class, 'index'])->name('kpi.index');
        Route::get('pemeriksaan', [PemeriksaanController::class, 'index'])->name('pemeriksaan.index');
        Route::get('audit-log', [AuditLogController::class, 'index'])->name('auditlog.index');
    });
    Route::post('pemeriksaan', [PemeriksaanController::class, 'store'])->name('pemeriksaan.store')->middleware('role:owner');
    });
});
