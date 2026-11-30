<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\BankSettingController;
use App\Http\Controllers\Admin\DatabaseBackupController;
use App\Http\Controllers\Admin\JadwalPiketController;
use App\Http\Controllers\Admin\NasabahKesiswaanController;
use App\Http\Controllers\Admin\PetugasController;
use App\Http\Controllers\Admin\TransaksiReversalController;
use App\Http\Controllers\Auth\AuthenticationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\NasabahController;
use App\Http\Controllers\RekeningController;
use App\Http\Controllers\TransaksiController;
use App\Http\Controllers\TutupKasirController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticationController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticationController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('login.store');
});

Route::middleware(['auth', 'password.diperbarui'])->group(function (): void {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/password/ganti', [AuthenticationController::class, 'editPassword'])->name('password.change');
    Route::put('/password/ganti', [AuthenticationController::class, 'updatePassword'])->name('password.update');
    Route::post('/logout', [AuthenticationController::class, 'destroy'])->name('logout');

    Route::middleware('role:admin,petugas')->group(function (): void {
        Route::middleware('jadwal.aktif')->group(function (): void {
            Route::get('nasabah', [NasabahController::class, 'index'])->name('nasabah.index');
            Route::get('nasabah/create', [NasabahController::class, 'create'])->name('nasabah.create');
            Route::post('nasabah', [NasabahController::class, 'store'])->name('nasabah.store');
            Route::get('nasabah/{nasabah}', [NasabahController::class, 'show'])->name('nasabah.show');
            Route::get('nasabah/{nasabah}/edit', [NasabahController::class, 'edit'])->name('nasabah.edit');
            Route::put('nasabah/{nasabah}', [NasabahController::class, 'update'])->name('nasabah.update');

            Route::get('rekening', [RekeningController::class, 'index'])->name('rekening.index');
            Route::get('rekening/{rekening}', [RekeningController::class, 'show'])->name('rekening.show');
            Route::get('rekening/{rekening}/buku-tabungan', [RekeningController::class, 'bukuTabungan'])->name('rekening.buku-tabungan');

            Route::get('transaksi', [TransaksiController::class, 'index'])->name('transaksi.index');
            Route::get('transaksi/create', [TransaksiController::class, 'create'])->name('transaksi.create');
            Route::post('transaksi', [TransaksiController::class, 'store'])->name('transaksi.store');
            Route::get('transaksi/{transaksi}', [TransaksiController::class, 'show'])->name('transaksi.show');
            Route::get('transaksi/{transaksi}/struk', [TransaksiController::class, 'cetakStruk'])->name('transaksi.struk');

            Route::get('laporan', [LaporanController::class, 'index'])->name('laporan.index');
            Route::get('laporan/cetak', [LaporanController::class, 'cetak'])->name('laporan.cetak');
            Route::get('laporan/ekspor-excel', [LaporanController::class, 'exportExcel'])->name('laporan.excel');
            Route::get('laporan/ekspor-pdf', [LaporanController::class, 'exportPdf'])->name('laporan.pdf');

            Route::get('tutup-kasir', [TutupKasirController::class, 'index'])->name('tutup-kasir.index');
            Route::get('tutup-kasir/{jadwalPiket}/buat', [TutupKasirController::class, 'create'])->name('tutup-kasir.create');
            Route::post('tutup-kasir/{jadwalPiket}', [TutupKasirController::class, 'store'])->name('tutup-kasir.store');
            Route::get('tutup-kasir/hasil/{tutupKasir}', [TutupKasirController::class, 'show'])->name('tutup-kasir.show');
        });
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('nasabah/kesiswaan', [NasabahKesiswaanController::class, 'index'])->name('nasabah.kesiswaan');
        Route::post('nasabah/kenaikan-kelas', [NasabahKesiswaanController::class, 'promote'])->name('nasabah.promote');
        Route::post('nasabah/kelulusan', [NasabahKesiswaanController::class, 'graduate'])->name('nasabah.graduate');
        Route::get('nasabah/perlu-ditinjau', [NasabahKesiswaanController::class, 'review'])->name('nasabah.review');
        Route::get('pengaturan', [BankSettingController::class, 'edit'])->name('settings.edit');
        Route::put('pengaturan', [BankSettingController::class, 'update'])->name('settings.update');
        Route::post('backup', [DatabaseBackupController::class, 'download'])->name('backup.download');

        Route::get('petugas', [PetugasController::class, 'index'])->name('petugas.index');
        Route::get('petugas/create', [PetugasController::class, 'create'])->name('petugas.create');
        Route::post('petugas', [PetugasController::class, 'store'])->name('petugas.store');
        Route::get('petugas/import', [PetugasController::class, 'importForm'])->name('petugas.import');
        Route::post('petugas/import', [PetugasController::class, 'import'])->name('petugas.import.store');
        Route::get('petugas/{petugas}/edit', [PetugasController::class, 'edit'])->name('petugas.edit');
        Route::put('petugas/{petugas}', [PetugasController::class, 'update'])->name('petugas.update');
        Route::get('petugas/{petugas}', [PetugasController::class, 'show'])->name('petugas.show');
        Route::post('petugas/{petugas}/reset-password', [PetugasController::class, 'resetPassword'])->name('petugas.reset-password');
        Route::patch('petugas/{petugas}/status', [PetugasController::class, 'updateStatus'])->name('petugas.status');

        Route::get('jadwal-piket', [JadwalPiketController::class, 'index'])->name('jadwal.index');
        Route::get('jadwal-piket/create', [JadwalPiketController::class, 'create'])->name('jadwal.create');
        Route::post('jadwal-piket', [JadwalPiketController::class, 'store'])->name('jadwal.store');
        Route::get('jadwal-piket/{sesi}/edit', [JadwalPiketController::class, 'edit'])->name('jadwal.edit');
        Route::put('jadwal-piket/{sesi}', [JadwalPiketController::class, 'update'])->name('jadwal.update');
        Route::patch('jadwal-piket/{sesi}/batal', [JadwalPiketController::class, 'cancel'])->name('jadwal.cancel');

        Route::get('aktivitas', [ActivityLogController::class, 'index'])->name('aktivitas.index');
        Route::get('aktivitas/{activityLog}', [ActivityLogController::class, 'show'])->name('aktivitas.show');

        Route::get('transaksi/{transaksi}/reversal', [TransaksiReversalController::class, 'create'])->name('transaksi.reversal.create');
        Route::post('transaksi/{transaksi}/reversal', [TransaksiReversalController::class, 'store'])->name('transaksi.reversal.store');
        Route::post('tutup-kasir/{tutupKasir}/koreksi', [TutupKasirController::class, 'correct'])->name('tutup-kasir.correct');
        Route::post('tutup-kasir/{tutupKasir}/review', [TutupKasirController::class, 'review'])->name('tutup-kasir.review');
    });

    Route::middleware('role:admin')->group(function (): void {
        Route::get('nasabah/{nasabah}/konfirmasi-hapus', [NasabahController::class, 'confirmDelete'])->name('nasabah.confirm-delete');
        Route::delete('nasabah/{nasabah}', [NasabahController::class, 'destroy'])->name('nasabah.destroy');
        Route::patch('nasabah/{id}/status', [NasabahController::class, 'updateStatus'])->name('nasabah.update-status');
        Route::patch('rekening/{rekening}/status', [RekeningController::class, 'updateStatus'])->name('rekening.update-status');
        Route::post('rekening/{rekening}/tutup', [RekeningController::class, 'close'])->name('rekening.close');
    });

        // PORTAL KHUSUS NASABAH (Siswa / Guru)
    Route::middleware('role:nasabah')->prefix('portal')->name('portal.')->group(function (): void {
        Route::get('mutasi', [\App\Http\Controllers\NasabahPortalController::class, 'mutasi'])->name('mutasi');
        Route::get('profil', [\App\Http\Controllers\NasabahPortalController::class, 'profil'])->name('profil');
    });

    // Nasabah routes
Route::middleware(['auth', 'role:nasabah'])->prefix('portal')->group(function () {
    Route::get('/mutasi', [App\Http\Controllers\NasabahPortalController::class, 'mutasi'])
        ->name('nasabah.mutasi');

    Route::get('/profil', [App\Http\Controllers\NasabahPortalController::class, 'profil'])
        ->name('nasabah.profil');
});

// ------- Nasabah routes -------
Route::middleware(['auth', 'role:nasabah'])->prefix('portal')->group(function () {
    Route::get('/mutasi', [App\Http\Controllers\NasabahPortalController::class, 'mutasi'])
        ->name('nasabah.mutasi');
    Route::get('/profil', [App\Http\Controllers\NasabahPortalController::class, 'profil'])
        ->name('nasabah.profil');
});
});
