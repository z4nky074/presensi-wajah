
<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\GuruController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\DatasetController;
use App\Http\Controllers\GuruAreaController;
use App\Http\Controllers\TempatSampahController;
use Illuminate\Support\Facades\Route;

// ==================================================
// AUTHENTICATION
// ==================================================

Route::get('/', fn () => redirect()->route('login'));

Route::get('/login', [AuthController::class, 'form'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:10,1')
    ->name('login.proses');

Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout');

// ==================================================
// ADMIN
// ==================================================

Route::middleware('role:admin')
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Dashboard Admin
Route::get('/', [DashboardController::class, 'admin'])
    ->name('dashboard');

        // Manajemen Kelas
        Route::resource('kelas', KelasController::class)
            ->except('show')
            ->parameters(['kelas' => 'kelas']);

        // Manajemen Siswa
        Route::resource('siswa', SiswaController::class)
            ->except('show')
            ->parameters(['siswa' => 'siswa']);

        // Manajemen Guru
        Route::resource('guru', GuruController::class)
            ->except('show')
            ->parameters(['guru' => 'guru']);

        // Dataset Wajah
        Route::get('/dataset', [DatasetController::class, 'index'])
            ->name('dataset.index');

        Route::post('/dataset', [DatasetController::class, 'store'])
            ->name('dataset.store');

        Route::get('/dataset/{dataset}/foto', [DatasetController::class, 'foto'])
            ->name('dataset.foto');

        Route::delete('/dataset/{dataset}', [DatasetController::class, 'destroy'])
            ->name('dataset.destroy');

      // Tempat Sampah Admin
Route::get('/tempat-sampah', [TempatSampahController::class, 'index'])
    ->name('tempat-sampah.index');

Route::post('/tempat-sampah/presensi/{id}/restore', [TempatSampahController::class, 'restorePresensi'])
    ->name('tempat-sampah.presensi.restore');

Route::delete('/tempat-sampah/presensi/{id}', [TempatSampahController::class, 'forceDeletePresensi'])
    ->name('tempat-sampah.presensi.force-delete');

// Tambahan untuk Sampah Siswa
Route::post('/tempat-sampah/siswa/{id}/restore', [TempatSampahController::class, 'restoreSiswa'])
    ->name('tempat-sampah.siswa.restore');

Route::delete('/tempat-sampah/siswa/{id}', [TempatSampahController::class, 'forceDeleteSiswa'])
    ->name('tempat-sampah.siswa.force-delete');
    });

// ==================================================
// GURU WALI KELAS
// ==================================================

Route::middleware('role:guru_wali_kelas')
    ->prefix('guru')
    ->name('guru.')
    ->group(function () {

        // Daftar Siswa Kelas Wali
        Route::get('/', [GuruAreaController::class, 'index'])
            ->name('dashboard');

        // Presensi Siswa
        Route::get('/presensi', [GuruAreaController::class, 'presensi'])
            ->name('presensi.index');

        // Hapus Satu Catatan Presensi
        Route::delete('/presensi/{presensi}', [GuruAreaController::class, 'destroyPresensi'])
            ->name('presensi.destroy');

        // Tempat Sampah Guru
        Route::get('/tempat-sampah', [GuruAreaController::class, 'tempatSampah'])
            ->name('tempat-sampah.index');
    });

// ==================================================
// JADWAL PRESENSI
// ==================================================

// Jadwal dapat dilihat Admin dan Guru Wali Kelas
Route::get('/jadwal', [JadwalController::class, 'index'])
    ->middleware('role:admin,guru_wali_kelas')
    ->name('jadwal.index');

// Manajemen Jadwal hanya Admin
Route::middleware('role:admin')->group(function () {

    Route::resource('jadwal', JadwalController::class)
        ->except(['index', 'show'])
        ->parameters(['jadwal' => 'jadwal']);
});
