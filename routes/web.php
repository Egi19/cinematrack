<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BioskopController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FilmController;
use App\Http\Controllers\RekapController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

// --- Guest ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

// --- Authenticated ---
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // =========================================================================
    // AKSES PEMANTAUAN (GET ONLY): Admin Data Admission & Manajemen (Read-Only)
    // =========================================================================
    Route::middleware('role:admin,manajemen')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/export-pdf', [DashboardController::class, 'exportPdf'])->name('dashboard.export-pdf');

        // Rincian Live Tracking Harian (Read-Only untuk Manajemen, Full Interaktif untuk Admin)
        Route::get('/rekaps/create', [RekapController::class, 'create'])->name('rekaps.create');

        // Arsip & Laporan Rekap Harian
        Route::get('/rekaps', [RekapController::class, 'index'])->name('rekaps.index');
    });

    // =========================================================================
    // AKSES OPERASIONAL PENUH (CRUD & WRITE): KHUSUS Admin Data Admission
    // =========================================================================
    Route::middleware('role:admin')->group(function () {
        // AJAX: daftar bioskop & aksi tulis Live Tracking Harian
        Route::get('/ajax/bioskops', [RekapController::class, 'bioskopOptions'])->name('ajax.bioskops');
        Route::post('/ajax/rekaps/autosave', [RekapController::class, 'autoSave'])->name('ajax.rekaps.autosave');
        Route::post('/ajax/rekaps/add-location', [RekapController::class, 'ajaxAddLocation'])->name('ajax.rekaps.add-location');
        Route::post('/ajax/rekaps/delete-row', [RekapController::class, 'ajaxDeleteRow'])->name('ajax.rekaps.delete-row');

        // Salin Jadwal Lokasi Aktif ke Tanggal Berikutnya, Hapus Satu Tanggal Sekaligus, & Pulihkan Penanda
        Route::post('/rekaps/duplicate-worksheet', [RekapController::class, 'duplicateWorksheet'])->name('rekaps.duplicate-worksheet');
        Route::delete('/rekaps/destroy-by-date', [RekapController::class, 'destroyByDate'])->name('rekaps.destroy-by-date');
        Route::post('/rekaps/restore-dropped', [RekapController::class, 'restoreDroppedBioskops'])->name('rekaps.restore-dropped');

        // Kelola daftar bioskop per film
        Route::post('/rekaps/film-bioskops/attach', [RekapController::class, 'attachBioskops'])->name('rekaps.film-bioskops.attach');
        Route::post('/rekaps/film-bioskops/store-new', [RekapController::class, 'storeAndAttachBioskop'])->name('rekaps.film-bioskops.store-new');
        Route::delete('/rekaps/film-bioskops/{film}/{bioskop}', [RekapController::class, 'detachBioskop'])->name('rekaps.film-bioskops.detach');

        // Aksi tulis Rekap (store, edit, update, destroy)
        Route::post('/rekaps', [RekapController::class, 'store'])->name('rekaps.store');
        Route::get('/rekaps/{rekap}/edit', [RekapController::class, 'edit'])->name('rekaps.edit');
        Route::put('/rekaps/{rekap}', [RekapController::class, 'update'])->name('rekaps.update');
        Route::patch('/rekaps/{rekap}', [RekapController::class, 'update']);
        Route::delete('/rekaps/{rekap}', [RekapController::class, 'destroy'])->name('rekaps.destroy');

        // Direktori Bioskop & Data Film (CRUD penuh khusus Admin Data Admission)
        Route::resource('bioskops', BioskopController::class)->except('show');
        Route::resource('films', FilmController::class)->except('show');
    });
});
