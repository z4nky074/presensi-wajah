<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\Siswa;
use App\Models\Presensi;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class GuruAreaController extends Controller
{
    /**
     * Mengambil akun guru yang sedang login.
     */
    private function guruLogin(): Guru
    {
        return Guru::with('kelasWali')
            ->findOrFail(session('auth_id'));
    }

    /**
     * Dashboard dan daftar siswa kelas guru.
     */
    public function index(Request $request)
    {
        $guru = $this->guruLogin();

        abort_unless(
            $guru->jenis_guru === 'wali_kelas' && $guru->id_kelas,
            403,
            'Akun ini bukan Guru Wali Kelas.'
        );

        // Query daftar siswa aktif kelas wali.
        $query = Siswa::where('id_kelas', $guru->id_kelas)
            ->with('kelas')
            ->orderBy('nama');

        if ($request->filled('q')) {
            $kata = '%' . $request->q . '%';

            $query->where(function ($w) use ($kata) {
                $w->where('nama', 'like', $kata)
                    ->orWhere('nis', 'like', $kata);
            });
        }

        // Total siswa aktif dalam kelas.
        $totalSiswa = Siswa::where('id_kelas', $guru->id_kelas)
            ->count();

        // Presensi siswa kelas wali hari ini.
        $presensiHariIni = Presensi::whereNotNull('id_siswa')
            ->whereDate('tanggal', Carbon::today())
            ->whereHas('siswa', function ($q) use ($guru) {
                $q->where('id_kelas', $guru->id_kelas);
            });

        $sudahPresensi = (clone $presensiHariIni)->count();

        $terlambat = (clone $presensiHariIni)
            ->where('status', 'Terlambat')
            ->count();

        $belumPresensi = max(0, $totalSiswa - $sudahPresensi);

        // Sepuluh aktivitas presensi terbaru kelas wali.
        $presensiTerbaru = Presensi::whereNotNull('id_siswa')
            ->whereHas('siswa', function ($q) use ($guru) {
                $q->where('id_kelas', $guru->id_kelas);
            })
            ->with('siswa')
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_masuk')
            ->limit(10)
            ->get();

        return view('guru.siswa.index', [
            'guru' => $guru,
            'kelas' => $guru->kelasWali,
            'daftar' => $query->paginate(20)->withQueryString(),

            'totalSiswa' => $totalSiswa,
            'sudahPresensi' => $sudahPresensi,
            'terlambat' => $terlambat,
            'belumPresensi' => $belumPresensi,
            'presensiTerbaru' => $presensiTerbaru,
        ]);
    }

    /**
     * Menampilkan presensi aktif kelas guru.
     */
    public function presensi()
    {
        $guru = $this->guruLogin();

        abort_unless(
            $guru->jenis_guru === 'wali_kelas' && $guru->id_kelas,
            403
        );

        $daftar = Presensi::whereHas('siswa', function ($query) use ($guru) {
            $query->where('id_kelas', $guru->id_kelas);
        })
            ->with('siswa')
            ->orderByDesc('tanggal')
            ->paginate(20);

        return view('guru.presensi.index', [
            'guru' => $guru,
            'kelas' => $guru->kelasWali,
            'daftar' => $daftar,
        ]);
    }

    /**
     * Menghapus satu catatan presensi secara mandiri.
     */
    public function destroyPresensi(Presensi $presensi)
    {
        $guru = $this->guruLogin();

        abort_unless(
            $guru->jenis_guru === 'wali_kelas'
            && $guru->id_kelas
            && $presensi->id_siswa
            && Siswa::withTrashed()
                ->where('id_siswa', $presensi->id_siswa)
                ->where('id_kelas', $guru->id_kelas)
                ->exists(),
            403,
            'Anda tidak berhak menghapus presensi kelas lain.'
        );

        $presensi->deleted_with_siswa = false;
        $presensi->save();
        $presensi->delete();

        return back()->with(
            'success',
            'Catatan presensi dipindahkan ke Tempat Sampah.'
        );
    }

    /**
     * Menampilkan presensi terhapus khusus kelas guru.
     * Guru hanya dapat melihat, tidak dapat memulihkan
     * atau menghapus permanen.
     */
    public function tempatSampah()
    {
        $guru = $this->guruLogin();

        abort_unless(
            $guru->jenis_guru === 'wali_kelas' && $guru->id_kelas,
            403,
            'Akun ini bukan Guru Wali Kelas.'
        );

        $presensiTerhapus = Presensi::onlyTrashed()
            ->whereHas('siswa', function ($query) use ($guru) {
                $query->withTrashed()
                    ->where('id_kelas', $guru->id_kelas);
            })
            ->with([
                'siswa' => function ($query) {
                    $query->withTrashed()->with('kelas');
                }
            ])
            ->orderByDesc('deleted_at')
            ->paginate(10);

        return view('guru.tempat-sampah.index', [
            'guru' => $guru,
            'kelas' => $guru->kelasWali,
            'presensiTerhapus' => $presensiTerhapus,
        ]);
    }
}
