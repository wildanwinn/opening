<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DashboardHarianController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\OdpController;
use App\Http\Controllers\StoController;
use App\Http\Controllers\TeknisiController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\TugasController;
use App\Http\Controllers\CorlapController;
use App\Http\Controllers\UploadController;
use App\Http\Controllers\ValidasiController;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/login',  [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard-harian', [DashboardHarianController::class, 'index'])->name('dashboard.harian');
    Route::get('/dashboard-harian/data', [DashboardHarianController::class, 'data'])->name('dashboard.harian.data');

    // Tampilan mobile teknisi: Mulai -> Lokasi -> Pre -> Validasi -> Selesai
    Route::middleware('role:teknisi')->group(function () {
        Route::get('/tugas', [TugasController::class, 'index'])->name('tugas.index');
        Route::get('/tugas/data', [TugasController::class, 'data'])->name('tugas.data');
        Route::post('/tugas/{monitoring}/mulai', [TugasController::class, 'mulai'])->name('tugas.mulai');
        Route::get('/tugas/{monitoring}/pre', [TugasController::class, 'pre'])->name('tugas.pre');
        Route::post('/tugas/{monitoring}/pre', [TugasController::class, 'simpanPre'])->name('tugas.pre.simpan');
        Route::get('/tugas/{monitoring}/lokasi', [TugasController::class, 'lokasi'])->name('tugas.lokasi');
        Route::post('/tugas/{monitoring}/tiba', [TugasController::class, 'tiba'])->name('tugas.tiba');
        Route::get('/tugas/{monitoring}/validasi', [TugasController::class, 'validasi'])->name('tugas.validasi');
        Route::post('/tugas/{monitoring}/kendala', [TugasController::class, 'nyatakanKendala'])->name('tugas.kendala');
        Route::post('/tugas/{monitoring}/foto/{slot}', [TugasController::class, 'unggahFoto'])->name('tugas.foto.unggah');
    });

    // Foto evident: teknisi (tugasnya sendiri), admin/HD (validasi), dan corlap (verifikasi kendala); haknya dicek di controller
    Route::get('/foto/{foto}', [TugasController::class, 'foto'])->middleware('role:admin,hd,teknisi,corlap')->name('foto.tampil');

    // Semua role boleh lihat data
    Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');
    Route::get('/monitoring/{monitoring}', [MonitoringController::class, 'show'])->name('monitoring.show');

    // Edit Data (lengkapi kolom kosong, ubah status & memo): admin, HD, teknisi
    Route::middleware('role:admin,hd,teknisi')->group(function () {
        Route::put('/monitoring/{monitoring}', [MonitoringController::class, 'update'])
            ->name('monitoring.update');
    });

    // Admin & HD bisa mengirim tugas ke teknisi (tombol Send) dan memakai Loker Helpdesk
    Route::middleware('role:admin,hd')->group(function () {
        Route::get('/loker', [\App\Http\Controllers\LokerController::class, 'index'])->name('loker.index');
        Route::post('/loker/{monitoring}/ambil', [\App\Http\Controllers\LokerController::class, 'ambil'])->name('loker.ambil');
        Route::post('/monitoring/{monitoring}/assign', [MonitoringController::class, 'assignTeknisi'])
            ->name('monitoring.assign');

        Route::get('/validasi', [ValidasiController::class, 'index'])->name('validasi.index');
        Route::get('/validasi/data', [ValidasiController::class, 'data'])->name('validasi.data');
        Route::post('/validasi/{monitoring}/ambil', [ValidasiController::class, 'ambil'])->name('validasi.ambil');
        Route::get('/validasi/{monitoring}', [ValidasiController::class, 'show'])->name('validasi.show');
        Route::post('/validasi/{monitoring}/setujui', [ValidasiController::class, 'setujui'])->name('validasi.setujui');
        Route::post('/validasi/{monitoring}/tolak', [ValidasiController::class, 'tolak'])->name('validasi.tolak');
    });

    // Corlap & Admin memverifikasi order kendala -> jika valid diteruskan ke TSEL
    Route::middleware('role:admin,corlap')->group(function () {
        Route::get('/corlap', [CorlapController::class, 'index'])->name('corlap.index');
        Route::get('/corlap/{monitoring}', [CorlapController::class, 'show'])->name('corlap.show');
        Route::post('/corlap/{monitoring}/verifikasi', [CorlapController::class, 'verifikasi'])->name('corlap.verifikasi');
        Route::post('/corlap/{monitoring}/tolak', [CorlapController::class, 'tolak'])->name('corlap.tolak');
    });

    // Khusus admin
    Route::middleware('role:admin')->group(function () {
        // Upload data: master, odp, kpro, bima (masing-masing sendiri, header divalidasi ketat)
        Route::get('/upload', [UploadController::class, 'index'])->name('monitoring.upload');
        Route::post('/upload/{jenis}/preview', [UploadController::class, 'preview'])->whereIn('jenis', ['master', 'odp', 'kpro', 'bima'])->name('upload.preview');
        Route::post('/upload/{batch}/proses', [UploadController::class, 'proses'])->whereNumber('batch')->name('upload.proses');
        Route::delete('/upload/{batch}', [UploadController::class, 'batal'])->whereNumber('batch')->name('upload.batal');

        // Master data
        Route::resource('sto', StoController::class)->except(['show']);
        Route::get('/odp/template', [OdpController::class, 'template'])->name('odp.template');
        Route::post('/odp/import', [OdpController::class, 'import'])->name('odp.import');
        Route::resource('odp', OdpController::class)->except(['show', 'create', 'edit']);
        Route::resource('teknisi', TeknisiController::class)->only(['index', 'show']);

        // Pengaturan
        Route::resource('user', UserController::class);
        Route::get('/session-log', [SessionController::class, 'index'])->name('session.index');
    });
});