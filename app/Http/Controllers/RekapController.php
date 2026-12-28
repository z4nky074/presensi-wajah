<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Presensi;
use App\Services\RekapExcel;
use Carbon\Carbon;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Rekap presensi siswa dan guru untuk dashboard admin dan guru (hanya melihat). */
class RekapController extends Controller
{
    /** Dashboard admin/guru: ringkasan presensi hari ini. */
    public function dashboard(Request $request)
    {
        $role    = $request->session()->get('auth_role');
        $tanggal = Carbon::today()->toDateString();

        $hariIni = Presensi::with(['siswa.kelas', 'guru.kelas'])->where('tanggal', $tanggal);

        $ringkasan = [
            'siswa_hadir'     => (clone $hariIni)->whereNotNull('id_siswa')->where('status', 'Hadir')->count(),
            'siswa_terlambat' => (clone $hariIni)->whereNotNull('id_siswa')->where('status', 'Terlambat')->count(),
            'guru_hadir'      => (clone $hariIni)->whereNotNull('id_guru')->where('status', 'Hadir')->count(),
            'guru_terlambat'  => (clone $hariIni)->whereNotNull('id_guru')->where('status', 'Terlambat')->count(),
        ];

        $filter = $request->validate([
            'q' => 'nullable|string|max:100',
            'peran' => 'nullable|in:siswa,guru',
        ]);
        $q = trim($filter['q'] ?? '');
        $peran = $filter['peran'] ?? '';
        $terbaruQuery = clone $hariIni;

        if ($peran === 'siswa') {
            $terbaruQuery->whereNotNull('id_siswa');
        } elseif ($peran === 'guru') {
            $terbaruQuery->whereNotNull('id_guru');
        }

        if ($q !== '') {
            $kata = '%'.$q.'%';
            $terbaruQuery->where(fn ($w) => $w
                ->whereHas('siswa', fn ($s) => $s->where('nama', 'like', $kata)->orWhere('nis', 'like', $kata))
                ->orWhereHas('guru', fn ($g) => $g->where('nama', 'like', $kata)->orWhere('nip', 'like', $kata)));
        }

        $terbaru = $terbaruQuery->orderByDesc('updated_at')->orderByDesc('id_presensi')
            ->paginate(8)->withQueryString();

        return view($role === 'admin' ? 'admin.dashboard' : 'guru.dashboard', [
            'ringkasan' => $ringkasan,
            'terbaru'   => $terbaru,
            'tanggal'   => $tanggal,
            'q'         => $q,
            'peran'     => $peran,
        ]);
    }

    /** Daftar presensi dengan filter tanggal, peran, kelas, dan status. */
    public function index(Request $request)
    {
        [$filter, $dari, $sampai] = $this->filterRekap($request);
        $query = $this->queryRekap($filter, $dari, $sampai);
        $role = $request->session()->get('auth_role');
        $bolehExport = $role === 'admin' || (
            $role === 'guru' && Guru::whereKey($request->session()->get('auth_id'))
                ->whereNotNull('id_kelas')->exists()
        );

        return view('rekap.index', [
            'daftar' => $query->paginate(25)->withQueryString(),
            'kelas'  => Kelas::orderBy('nama_kelas')->get(),
            'dari'   => $dari,
            'sampai' => $sampai,
            'filter' => $filter,
            'bolehExport' => $bolehExport,
        ]);
    }

    /** Unduh CSV semua baris yang sesuai filter, bukan hanya halaman aktif. */
    public function export(Request $request)
    {
        [$query, $peran, $dari, $sampai] = $this->siapkanExport($request);
        $namaFile = "rekap-presensi-{$peran}-{$dari}-{$sampai}.csv";

        return response()->streamDownload(function () use ($query, $peran) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            $tulis = static fn (array $baris) => fputcsv($out, $baris, ',', '"', '', "\r\n");
            $tulis([
                'Nomor',
                $peran === 'siswa' ? 'NIS' : 'NIP',
                $peran === 'siswa' ? 'Nama Siswa' : 'Nama Guru',
                'Kelas',
                'Tanggal Presensi',
                'Jam Masuk',
                'Status Presensi',
                'Metode Presensi',
                'Keterangan',
            ]);

            $jumlah = ['Hadir' => 0, 'Terlambat' => 0];
            $nomor = 0;
            foreach ($query->lazy(500) as $p) {
                $pemilik = $peran === 'siswa' ? $p->siswa : $p->guru;
                $identitas = $peran === 'siswa' ? $pemilik?->nis : $pemilik?->nip;
                $metode = $p->metode_verifikasi === 'face_recognition'
                    ? 'Face Recognition'
                    : $this->amanCsv($p->metode_verifikasi);
                $keterangan = $p->status === 'Terlambat'
                    ? $p->durasi_keterlambatan
                    : '-';

                $tulis([
                    ++$nomor,
                    $this->amanCsv($identitas),
                    $this->amanCsv($p->nama),
                    $this->amanCsv($p->nama_kelas),
                    $p->tanggal->format('Y-m-d'),
                    $p->jam_masuk ? substr($p->jam_masuk, 0, 5) : '-',
                    $p->status,
                    $metode,
                    $keterangan,
                ]);

                if (isset($jumlah[$p->status])) {
                    $jumlah[$p->status]++;
                }
            }

            $tulis([]);
            $tulis(['REKAPITULASI STATUS']);
            $tulis(['Status', 'Jumlah']);
            foreach ($jumlah as $status => $total) {
                $tulis([$status, $total]);
            }
            // Skema saat ini hanya menyimpan Hadir dan Terlambat.
            // Tidak boleh menyimpulkan Izin, Sakit, atau Alfa dari data kosong.
            foreach (['Izin', 'Sakit', 'Alfa'] as $status) {
                $tulis([$status, 'Tidak tersedia']);
            }
            $tulis(['Total presensi tercatat', $nomor]);
            fclose($out);
        }, $namaFile, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** Format Excel memiliki hak akses dan filter yang sama dengan CSV. */
    public function exportExcel(Request $request, RekapExcel $excel)
    {
        [$query, $peran, $dari, $sampai, $filter] = $this->siapkanExport($request);

        abort_unless(class_exists(Spreadsheet::class), 503,
            'Library PhpSpreadsheet belum terpasang. Hubungi administrator.');
        $maksimum = max(1, (int) config('sekolah.maksimum_baris_excel', 5000));
        abort_if((clone $query)->count() > $maksimum, 422,
            'Terlalu banyak data untuk Excel. Persempit periode atau gunakan CSV.');

        $kelas = ! empty($filter['id_kelas'])
            ? Kelas::find($filter['id_kelas'])?->nama_kelas ?? 'Kelas tidak ditemukan'
            : 'Semua kelas';

        $workbook = $excel->buat(
            $query->lazy(500),
            $peran,
            $dari,
            $sampai,
            $kelas,
            $filter['status'] ?? 'Semua status',
            trim($filter['q'] ?? ''),
            $maksimum
        );
        $namaFile = "rekap-presensi-{$peran}-{$dari}-{$sampai}.xlsx";

        return response()->streamDownload(function () use ($workbook) {
            try {
                $writer = new Xlsx($workbook);
                $writer->setPreCalculateFormulas(false);
                $writer->save('php://output');
            } finally {
                $workbook->disconnectWorksheets();
            }
        }, $namaFile, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function siapkanExport(Request $request): array
    {
        [$filter, $dari, $sampai] = $this->filterRekap($request);
        $role = $request->session()->get('auth_role');

        // Format default mengikuti kontrak CSV siswa. Admin dapat memilih Guru.
        $peran = $filter['peran'] ?? 'siswa';
        if ($role === 'guru') {
            // Otorisasi memakai ID guru dalam sesi dan foreign key, bukan nama.
            $guru = Guru::find($request->session()->get('auth_id'));
            abort_unless($guru && $guru->id_kelas, 403, 'Guru belum ditempatkan pada kelas.');
            abort_if($peran !== 'siswa', 403, 'Guru hanya dapat mengekspor presensi siswa kelas binaannya.');
            abort_if(! empty($filter['id_kelas']) && (int) $filter['id_kelas'] !== (int) $guru->id_kelas,
                403, 'Tidak dapat mengekspor kelas lain.');
            $filter['id_kelas'] = $guru->id_kelas;
        } else {
            abort_unless($role === 'admin', 403);
        }

        $filter['peran'] = $peran;
        $query = $this->queryRekap($filter, $dari, $sampai);
        return [$query, $peran, $dari, $sampai, $filter];
    }

    /** Buang risiko formula spreadsheet dari data teks yang berasal dari pengguna. */
    private function amanCsv(?string $nilai): string
    {
        if ($nilai === null || $nilai === '') {
            return '-';
        }

        // Pertahankan nilai teks, tetapi hindari interpretasi sebagai formula.
        if ($nilai !== '-' && preg_match('/^(?:[\t\r\n]|[\s\x{FEFF}]*[=+\-@])/u', $nilai)) {
            return "'".$nilai;
        }

        return $nilai;
    }

    private function filterRekap(Request $request): array
    {
        $filter = $request->validate([
            'q'        => 'nullable|string|max:100',
            'dari'     => 'nullable|date_format:Y-m-d',
            'sampai'   => 'nullable|date_format:Y-m-d',
            'peran'    => 'nullable|in:siswa,guru',
            'id_kelas' => 'nullable|integer',
            'status'   => 'nullable|in:Hadir,Terlambat',
        ]);

        $hariIni = Carbon::today()->toDateString();
        $dari    = $filter['dari'] ?? $hariIni;
        $sampai  = $filter['sampai'] ?? $dari;
        if ($sampai < $dari) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        return [$filter, $dari, $sampai];
    }

    private function queryRekap(array $filter, string $dari, string $sampai)
    {
        $query = Presensi::with(['siswa.kelas', 'guru.kelas'])
            ->whereBetween('tanggal', [$dari, $sampai])
            ->orderByDesc('tanggal')
            ->orderBy('jam_masuk')
            ->orderBy('id_presensi');

        if (($filter['peran'] ?? null) === 'siswa') {
            $query->whereNotNull('id_siswa');
        } elseif (($filter['peran'] ?? null) === 'guru') {
            $query->whereNotNull('id_guru');
        }

        if (trim($filter['q'] ?? '') !== '') {
            $kata = '%'.trim($filter['q']).'%';
            $query->where(fn ($w) => $w
                ->whereHas('siswa', fn ($s) => $s->where('nama', 'like', $kata)->orWhere('nis', 'like', $kata))
                ->orWhereHas('guru', fn ($g) => $g->where('nama', 'like', $kata)->orWhere('nip', 'like', $kata)));
        }

        if (! empty($filter['id_kelas'])) {
            $relasi = ($filter['peran'] ?? null) === 'guru' ? 'guru' : 'siswa';
            $query->whereHas($relasi, fn ($q) => $q->where('id_kelas', $filter['id_kelas']));
        }

        if (! empty($filter['status'])) {
            $query->where('status', $filter['status']);
        }

        return $query;
    }
}
