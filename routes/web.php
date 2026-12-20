<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\KapalController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\PengeluaranController;
use App\Http\Controllers\Admin\ScanController;
use App\Http\Controllers\Admin\TiketController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['auth', 'verified'])->prefix('admin')->name('admin.')->group(function () {
    // Dashboard (Semua role: Superadmin, Kasir, Operator, Admin Wahana)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Manajemen Kapal (Khusus Superadmin)
    Route::middleware('role:superadmin')->group(function () {
        Route::resource('kapal', KapalController::class);
    });

    // Pemesanan / Tiket & Catatan Pengeluaran - Aksi Tambah/Edit/Batal/Hapus (Superadmin & Kasir)
    Route::middleware('role:superadmin,kasir')->group(function () {
        Route::get('tiket/create', [TiketController::class, 'create'])->name('tiket.create');
        Route::post('tiket', [TiketController::class, 'store'])->name('tiket.store');
        Route::get('tiket/{tiket}/edit', [TiketController::class, 'edit'])->name('tiket.edit');
        Route::match(['put', 'patch'], 'tiket/{tiket}', [TiketController::class, 'update'])->name('tiket.update');
        Route::patch('tiket/{tiket}/cancel', [TiketController::class, 'cancel'])->name('tiket.cancel');
        Route::delete('tiket/{tiket}', [TiketController::class, 'destroy'])->name('tiket.destroy');

        Route::get('pengeluaran/create', [PengeluaranController::class, 'create'])->name('pengeluaran.create');
        Route::post('pengeluaran', [PengeluaranController::class, 'store'])->name('pengeluaran.store');
        Route::get('pengeluaran/{pengeluaran}/edit', [PengeluaranController::class, 'edit'])->name('pengeluaran.edit');
        Route::match(['put', 'patch'], 'pengeluaran/{pengeluaran}', [PengeluaranController::class, 'update'])->name('pengeluaran.update');
        Route::delete('pengeluaran/{pengeluaran}', [PengeluaranController::class, 'destroy'])->name('pengeluaran.destroy');
    });

    // Pemesanan / Tiket & Catatan Pengeluaran - Lihat, Cetak Struk, & Export (Superadmin, Kasir, & Admin Wahana)
    Route::middleware('role:superadmin,kasir,admin_wahana')->group(function () {
        Route::get('tiket', [TiketController::class, 'index'])->name('tiket.index');
        Route::get('tiket/{tiket}/print', [TiketController::class, 'print'])->name('tiket.print');
        Route::get('tiket/{tiket}', [TiketController::class, 'show'])->name('tiket.show');

        Route::get('pengeluaran', [PengeluaranController::class, 'index'])->name('pengeluaran.index');
        Route::get('pengeluaran/export-excel', [PengeluaranController::class, 'exportExcel'])->name('pengeluaran.export-excel');
        Route::get('pengeluaran/export-csv', [PengeluaranController::class, 'exportCsv'])->name('pengeluaran.export-csv');
    });

    // Redirect show pengeluaran ke edit khusus Superadmin & Kasir (didaftarkan setelah export-* agar tidak tertangkap wildcard)
    Route::middleware('role:superadmin,kasir')->group(function () {
        Route::get('pengeluaran/{pengeluaran}', [PengeluaranController::class, 'show'])->name('pengeluaran.show');
    });

    // Scan Tiket (Superadmin & Operator)
    Route::middleware('role:superadmin,operator')->group(function () {
        Route::get('scan', [ScanController::class, 'index'])->name('scan.index');
        Route::post('scan/process', [ScanController::class, 'process'])->name('scan.process');
        Route::post('scan/selesai-trip/{kapal}', [ScanController::class, 'selesaiTrip'])->name('scan.selesai-trip');
    });

    // Manajemen Pengguna (Khusus Superadmin)
    Route::middleware('role:superadmin')->group(function () {
        Route::resource('users', UserController::class);
    });

    // Laporan Transaksi Bulanan (Superadmin, Kasir, & Admin Wahana)
    Route::middleware('role:superadmin,kasir,admin_wahana')->group(function () {
        Route::get('laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('laporan/export-excel', [LaporanController::class, 'exportExcel'])->name('laporan.export-excel');
        Route::get('laporan/export-csv', [LaporanController::class, 'exportCsv'])->name('laporan.export-csv');
        Route::get('laporan/export', [LaporanController::class, 'export'])->name('laporan.export');
    });
});

// Alias agar route('dashboard') tetap bekerja
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
