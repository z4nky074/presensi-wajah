<?php

namespace App\Http\Controllers;

use App\Models\Presensi;
use App\Models\Siswa;

class TempatSampahController extends Controller
{
    /**
     * Menampilkan Sampah Presensi dan Sampah Siswa.
     */
    public function index()
    {
        $presensiTerhapus = Presensi::onlyTrashed()
            ->with([
                'siswa' => fn ($query) => $query
                    ->withTrashed()
                    ->with('kelas'),
            ])
            ->orderByDesc('deleted_at')
            ->paginate(10, ['*'], 'presensi_page');

        $siswaTerhapus = Siswa::onlyTrashed()
            ->with('kelas')
            ->orderByDesc('deleted_at')
            ->paginate(10, ['*'], 'siswa_page');

        return view('admin.tempat-sampah.index', [
            'presensiTerhapus' => $presensiTerhapus,
            'siswaTerhapus' => $siswaTerhapus,
        ]);
    }

    /**
     * Memulihkan satu catatan presensi.
     */
    public function restorePresensi($id)
    {
        $presensi = Presensi::onlyTrashed()->findOrFail($id);

        $presensi->restore();

        $presensi->update([
            'deleted_with_siswa' => false,
        ]);

        return redirect()
            ->route('admin.tempat-sampah.index', ['tab' => 'presensi'])
            ->with('success', 'Catatan presensi berhasil dipulihkan.');
    }

    /**
     * Menghapus satu catatan presensi secara permanen.
     */
    public function forceDeletePresensi($id)
    {
        $presensi = Presensi::onlyTrashed()->findOrFail($id);

        $presensi->forceDelete();

        return redirect()
            ->route('admin.tempat-sampah.index', ['tab' => 'presensi'])
            ->with('success', 'Catatan presensi berhasil dihapus permanen.');
    }

    /**
     * Memulihkan data siswa.
     */
    public function restoreSiswa($id)
    {
        $siswa = Siswa::onlyTrashed()->findOrFail($id);

        // Pastikan NIS belum digunakan siswa aktif lain.
        if (Siswa::where('nis', $siswa->nis)->exists()) {
            return back()->with(
                'error',
                'Siswa tidak dapat dipulihkan karena NIS sudah digunakan siswa aktif lain.'
            );
        }

        $siswa->restore();

        return redirect()
            ->route('admin.tempat-sampah.index', ['tab' => 'siswa'])
            ->with('success', 'Data siswa berhasil dipulihkan.');
    }

    /**
     * Menghapus data siswa secara permanen.
     */
    public function forceDeleteSiswa($id)
    {
        $siswa = Siswa::onlyTrashed()->findOrFail($id);

        // Periksa seluruh riwayat presensi, termasuk yang sudah dihapus.
        $memilikiPresensi = $siswa->presensi()
            ->withTrashed()
            ->exists();

        // Periksa Dataset Wajah.
        $memilikiDataset = $siswa->dataset()->exists();

        if ($memilikiPresensi || $memilikiDataset) {
            return back()->with(
                'error',
                'Siswa tidak dapat dihapus permanen karena masih memiliki riwayat presensi atau Dataset Wajah.'
            );
        }

        $siswa->forceDelete();

        return redirect()
            ->route('admin.tempat-sampah.index', ['tab' => 'siswa'])
            ->with('success', 'Data siswa berhasil dihapus permanen.');
    }
}
