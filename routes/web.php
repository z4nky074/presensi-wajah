<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\GuruController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\DatasetController;
use App\Http\Controllers\PresensiController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RekapController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/login', [AuthController::class, 'form'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.proses');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Kiosk tanpa login. CSRF (web middleware) dan rate limit tetap aktif.
Route::get('/presensi', [PresensiController::class, 'kiosk'])->name('presensi');
Route::post('/presensi/proses', [PresensiController::class, 'proses'])
    ->middleware('throttle:60,1')->name('presensi.proses');

Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [RekapController::class, 'dashboard'])->name('dashboard');
    Route::resource('kelas', KelasController::class)->except('show')->parameters(['kelas' => 'kelas']);
    Route::resource('siswa', SiswaController::class)->except('show')->parameters(['siswa' => 'siswa']);
    Route::resource('guru', GuruController::class)->except('show')->parameters(['guru' => 'guru']);

    // Dataset wajah (hanya admin)
    Route::get('/dataset', [DatasetController::class, 'index'])->name('dataset.index');
    Route::post('/dataset', [DatasetController::class, 'store'])->name('dataset.store');
    Route::get('/dataset/folder/{peran}/{id}', [DatasetController::class, 'show'])
        ->whereIn('peran', ['siswa', 'guru'])->whereNumber('id')->name('dataset.show');
    Route::get('/dataset/{dataset}/foto', [DatasetController::class, 'foto'])->name('dataset.foto');
    Route::delete('/dataset/{dataset}', [DatasetController::class, 'destroy'])->name('dataset.destroy');

});

Route::middleware('role:guru')->prefix('guru')->name('guru.')->group(function () {
    Route::get('/', [RekapController::class, 'dashboard'])->name('dashboard');
});

// Rekap presensi: admin dan guru boleh melihat
Route::get('/rekap', [RekapController::class, 'index'])
    ->middleware('role:admin,guru')
    ->name('rekap.index');
Route::get('/rekap/export', [RekapController::class, 'export'])
    ->middleware('role:admin,guru')
    ->name('rekap.export');
Route::get('/rekap/export/excel', [RekapController::class, 'exportExcel'])
    ->middleware('role:admin,guru')
    ->name('rekap.export.excel');



// Jadwal: admin dan guru boleh melihat
Route::get('/jadwal', [JadwalController::class, 'index'])
    ->middleware('role:admin,guru')
    ->name('jadwal.index');

Route::middleware('role:admin,guru')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

// Jadwal: hanya admin yang boleh mengubah
Route::middleware('role:admin')->group(function () {
    Route::resource('jadwal', JadwalController::class)
        ->except(['index', 'show'])
        ->parameters(['jadwal' => 'jadwal']);
});
