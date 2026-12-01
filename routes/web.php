<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\BezettingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImportExportController;
use App\Http\Controllers\KewenanganController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\PemetaanController;
use App\Http\Controllers\PengawasPerikananController;
use App\Http\Controllers\PetaJabatanController;
use App\Http\Controllers\PolsusController;
use App\Http\Controllers\PpnsController;
use App\Http\Controllers\RekapitulasiController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Models\Role;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Read-accessible to all authenticated roles (including Pimpinan / Viewer)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/bezetting', [BezettingController::class, 'index'])->name('bezetting.index');

    Route::get('/rekapitulasi/unit-kerja', [RekapitulasiController::class, 'unitKerja'])->name('rekap.unit-kerja');
    Route::get('/rekapitulasi/jabatan', [RekapitulasiController::class, 'jabatan'])->name('rekap.jabatan');

    Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan/{type}/excel', [ReportController::class, 'excel'])->name('reports.excel');
    Route::get('/laporan/{type}/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');

    Route::get('/pegawai', [PegawaiController::class, 'index'])->name('pegawai.index');
    Route::get('/pegawai/export/excel', [PegawaiController::class, 'exportExcel'])->name('pegawai.export');
    Route::get('/peta-jabatan', [PetaJabatanController::class, 'index'])->name('peta-jabatan.index');

    Route::get('/kewenangan', [KewenanganController::class, 'index'])->name('kewenangan.index');
    Route::get('/pengawas-perikanan', [PengawasPerikananController::class, 'index'])->name('pengawas-perikanan.index');
    Route::get('/polsus', [PolsusController::class, 'index'])->name('polsus.index');
    Route::get('/ppns', [PpnsController::class, 'index'])->name('ppns.index');

    // Write access: Admin Unit, Admin Kepegawaian, Super Admin
    $unitAdmins = Role::SUPER_ADMIN.','.Role::ADMIN_KEPEGAWAIAN.','.Role::ADMIN_UNIT;
    $hrAdmins = Role::SUPER_ADMIN.','.Role::ADMIN_KEPEGAWAIAN;

    Route::middleware('role:'.$unitAdmins)->group(function () {
        Route::get('/pegawai/create', [PegawaiController::class, 'create'])->name('pegawai.create');
        Route::post('/pegawai', [PegawaiController::class, 'store'])->name('pegawai.store');
        Route::get('/pegawai/{pegawai}/edit', [PegawaiController::class, 'edit'])->name('pegawai.edit');
        Route::put('/pegawai/{pegawai}', [PegawaiController::class, 'update'])->name('pegawai.update');
        Route::delete('/pegawai/{pegawai}', [PegawaiController::class, 'destroy'])->name('pegawai.destroy');

        Route::post('/kewenangan/assignment', [KewenanganController::class, 'storeAssignment'])->name('kewenangan.assignment.store');
        Route::delete('/kewenangan/assignment/{pegawaiKewenangan}', [KewenanganController::class, 'destroyAssignment'])->name('kewenangan.assignment.destroy');

        Route::post('/pengawas-perikanan', [PengawasPerikananController::class, 'store'])->name('pengawas-perikanan.store');
        Route::put('/pengawas-perikanan/{pengawasPerikanan}', [PengawasPerikananController::class, 'update'])->name('pengawas-perikanan.update');
        Route::delete('/pengawas-perikanan/{pengawasPerikanan}', [PengawasPerikananController::class, 'destroy'])->name('pengawas-perikanan.destroy');

        Route::post('/polsus', [PolsusController::class, 'store'])->name('polsus.store');
        Route::put('/polsus/{polsus}', [PolsusController::class, 'update'])->name('polsus.update');
        Route::delete('/polsus/{polsus}', [PolsusController::class, 'destroy'])->name('polsus.destroy');

        Route::post('/ppns', [PpnsController::class, 'store'])->name('ppns.store');
        Route::put('/ppns/{ppns}', [PpnsController::class, 'update'])->name('ppns.update');
        Route::delete('/ppns/{ppns}', [PpnsController::class, 'destroy'])->name('ppns.destroy');
        Route::post('/ppns/{ppns}/dokumen', [PpnsController::class, 'uploadDokumen'])->name('ppns.dokumen.upload');
        Route::get('/ppns/dokumen/{dokumen}/download', [PpnsController::class, 'downloadDokumen'])->name('ppns.dokumen.download');
        Route::delete('/ppns/dokumen/{dokumen}', [PpnsController::class, 'destroyDokumen'])->name('ppns.dokumen.destroy');
    });

    // Show routes placed after /create to avoid wildcard capture
    Route::get('/pegawai/{pegawai}', [PegawaiController::class, 'show'])->name('pegawai.show');
    Route::get('/pengawas-perikanan/{pengawasPerikanan}', [PengawasPerikananController::class, 'show'])->name('pengawas-perikanan.show');
    Route::get('/polsus/{polsus}', [PolsusController::class, 'show'])->name('polsus.show');
    Route::get('/ppns/{ppns}', [PpnsController::class, 'show'])->name('ppns.show');

    // HR & Master Data Administration: Super Admin & Admin Kepegawaian
    Route::middleware('role:'.$hrAdmins)->group(function () {
        Route::get('/master/{type?}', [MasterDataController::class, 'index'])->name('master.index');
        Route::post('/master/{type}', [MasterDataController::class, 'store'])->name('master.store');
        Route::put('/master/{type}/{id}', [MasterDataController::class, 'update'])->name('master.update');
        Route::delete('/master/{type}/{id}', [MasterDataController::class, 'destroy'])->name('master.destroy');

        Route::get('/pemetaan', [PemetaanController::class, 'index'])->name('pemetaan.index');
        Route::post('/pemetaan/unit', [PemetaanController::class, 'storeUnit'])->name('pemetaan.unit.store');
        Route::delete('/pemetaan/unit/{pemetaanUnit}', [PemetaanController::class, 'destroyUnit'])->name('pemetaan.unit.destroy');
        Route::post('/pemetaan/jabatan', [PemetaanController::class, 'storeJabatan'])->name('pemetaan.jabatan.store');
        Route::delete('/pemetaan/jabatan/{pemetaanJabatan}', [PemetaanController::class, 'destroyJabatan'])->name('pemetaan.jabatan.destroy');

        Route::get('/peta-jabatan/create', [PetaJabatanController::class, 'create'])->name('peta-jabatan.create');
        Route::post('/peta-jabatan', [PetaJabatanController::class, 'store'])->name('peta-jabatan.store');
        Route::get('/peta-jabatan/{petaJabatan}/edit', [PetaJabatanController::class, 'edit'])->name('peta-jabatan.edit');
        Route::put('/peta-jabatan/{petaJabatan}', [PetaJabatanController::class, 'update'])->name('peta-jabatan.update');
        Route::delete('/peta-jabatan/{petaJabatan}', [PetaJabatanController::class, 'destroy'])->name('peta-jabatan.destroy');

        Route::post('/kewenangan/master', [KewenanganController::class, 'storeMaster'])->name('kewenangan.master.store');
        Route::put('/kewenangan/master/{kewenangan}', [KewenanganController::class, 'updateMaster'])->name('kewenangan.master.update');

        Route::get('/impor', [ImportExportController::class, 'index'])->name('import.index');
        Route::get('/impor/template/{entity}', [ImportExportController::class, 'downloadTemplate'])->name('import.template');
        Route::post('/impor/preview', [ImportExportController::class, 'preview'])->name('import.preview');
        Route::post('/impor/commit', [ImportExportController::class, 'commit'])->name('import.commit');
        Route::post('/impor/cancel', [ImportExportController::class, 'cancelPreview'])->name('import.cancel');
    });

    Route::get('/peta-jabatan/{petaJabatan}', [PetaJabatanController::class, 'show'])->name('peta-jabatan.show');

    // System Settings & User Management: Super Admin only
    Route::middleware('role:'.Role::SUPER_ADMIN)->group(function () {
        Route::get('/pengaturan', [SettingsController::class, 'index'])->name('settings.index');
        Route::put('/pengaturan/sistem', [SettingsController::class, 'updateSettings'])->name('settings.update');
        Route::post('/pengaturan/users', [SettingsController::class, 'storeUser'])->name('settings.users.store');
        Route::put('/pengaturan/users/{user}', [SettingsController::class, 'updateUser'])->name('settings.users.update');
        Route::put('/pengaturan/roles/{role}', [SettingsController::class, 'updateRole'])->name('settings.roles.update');
    });
});
