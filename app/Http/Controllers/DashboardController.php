<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Presensi;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function admin()
    {
        $hariIni = Carbon::today();

        // Statistik data utama
        $totalSiswa = Siswa::count();
        $totalGuru = Guru::count();
        $totalKelas = Kelas::count();

        // Mengambil presensi siswa hari ini
        $presensiHariIni = Presensi::whereNotNull('id_siswa')
            ->whereDate('tanggal', $hariIni);

        $totalPresensi = (clone $presensiHariIni)->count();

        $totalHadir = (clone $presensiHariIni)
            ->where('status', 'Hadir')
            ->count();

        $totalTerlambat = (clone $presensiHariIni)
            ->where('status', 'Terlambat')
            ->count();

        // Siswa aktif yang belum melakukan presensi
        $belumPresensi = max(0, $totalSiswa - $totalPresensi);

        // Aktivitas presensi terbaru
        $presensiTerbaru = Presensi::with([
                'siswa.kelas',
                'guru',
            ])
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_masuk')
            ->limit(10)
            ->get();

        return view('admin.dashboard', compact(
            'totalSiswa',
            'totalGuru',
            'totalKelas',
            'totalPresensi',
            'totalHadir',
            'totalTerlambat',
            'belumPresensi',
            'presensiTerbaru'
        ));
    }
}
