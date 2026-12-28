<?php

namespace App\Http\Controllers;

use App\Models\DatasetWajah;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Services\FaceService;
use App\Services\PencocokWajah;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;

class DatasetController extends Controller
{
    /** Jumlah foto minimal per orang agar dataset dianggap lengkap. */
    private const MIN_FOTO = 3;

    public function __construct(private FaceService $face, private PencocokWajah $pencocok)
    {
    }

    public function index(Request $request)
    {
        $filter = $request->validate([
            'q'        => 'nullable|string|max:100',
            'peran'    => 'nullable|in:siswa,guru',
            'id_kelas' => 'nullable|integer|exists:kelas,id_kelas',
            'status'   => 'nullable|in:lengkap,kurang,kosong',
        ]);

        // Ambil jumlah dan ID sampul saja, bukan isi face_encoding atau file foto.
        // Folder diidentifikasi oleh pasangan (peran, ID), bukan nama orang.
        $semua = collect();
        foreach (['siswa' => Siswa::class, 'guru' => Guru::class] as $peran => $model) {
            $kolom = 'id_'.$peran;
            $ringkasan = DatasetWajah::whereNotNull($kolom)
                ->selectRaw($kolom.', COUNT(*) as jumlah, MAX(id_dataset) as sampul_id')
                ->groupBy($kolom)->get()->keyBy($kolom);

            $nomor = $peran === 'siswa' ? 'nis' : 'nip';
            $pemilik = $model::select($kolom, 'nama', $nomor, 'id_kelas')->with('kelas')->get();
            foreach ($pemilik as $orang) {
                $info = $ringkasan->get($orang->getKey());
                $semua->push($this->folderInfo(
                    $peran, $orang, (int) ($info?->jumlah ?? 0), $info?->sampul_id
                ));
            }
        }

        $ringkasan = [
            'total'   => $semua->count(),
            'lengkap' => $semua->where('status', 'lengkap')->count(),
            'kurang'  => $semua->where('status', 'kurang')->count(),
            'kosong'  => $semua->where('status', 'kosong')->count(),
        ];

        $q = trim($filter['q'] ?? '');
        $hasil = $semua->filter(function (array $folder) use ($filter, $q) {
            if (! empty($filter['peran']) && $folder['peran'] !== $filter['peran']) {
                return false;
            }
            if (! empty($filter['status']) && $folder['status'] !== $filter['status']) {
                return false;
            }
            if (! empty($filter['id_kelas']) && (string) $folder['id_kelas'] !== (string) $filter['id_kelas']) {
                return false;
            }

            return $q === '' || str_contains(mb_strtolower($folder['nama'].' '.$folder['nomor']), mb_strtolower($q));
        })->sortBy('nama', SORT_NATURAL | SORT_FLAG_CASE)->values();

        $page = LengthAwarePaginator::resolveCurrentPage();
        $folder = new LengthAwarePaginator(
            $hasil->forPage($page, 12)->values(),
            $hasil->count(),
            12,
            $page,
            ['path' => $request->url()]
        );

        return view('dataset.index', [
            'folder'    => $folder->withQueryString(),
            'ringkasan' => $ringkasan,
            'filter'    => $filter,
            'kelas'     => Kelas::orderBy('nama_kelas')->get(),
            'min'       => self::MIN_FOTO,
        ]);
    }

    /** Galeri satu pemilik, termasuk pemilik yang belum mempunyai sampel. */
    public function show(string $peran, string $id)
    {
        abort_unless(in_array($peran, ['siswa', 'guru'], true), 404);
        $model = $peran === 'siswa' ? Siswa::class : Guru::class;
        $pemilik = $model::with('kelas')->findOrFail($id);
        $daftar = $pemilik->dataset()
            ->select('id_dataset', 'tanggal_upload')
            ->orderByDesc('id_dataset')
            ->paginate(20);

        return view('dataset.show', [
            'folder' => $this->folderInfo($peran, $pemilik, $daftar->total()),
            'daftar' => $daftar,
            'min'    => self::MIN_FOTO,
        ]);
    }

    private function folderInfo(string $peran, Siswa|Guru $orang, int $jumlah, $sampul = null): array
    {
        return [
            'peran'     => $peran,
            'id'        => $orang->getKey(),
            'nama'      => $orang->nama,
            'nomor'     => $peran === 'siswa' ? $orang->nis : ($orang->nip ?? ''),
            'kelas'     => $orang->kelas?->nama_kelas ?? '-',
            'id_kelas'  => $orang->id_kelas,
            'jumlah'    => $jumlah,
            'sampul_id' => $sampul,
            'status'    => $jumlah === 0 ? 'kosong' : ($jumlah < self::MIN_FOTO ? 'kurang' : 'lengkap'),
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'peran'    => 'required|in:siswa,guru',
            'id_siswa' => 'required_if:peran,siswa|nullable|exists:siswa,id_siswa',
            'id_guru'  => 'required_if:peran,guru|nullable|exists:guru,id_guru',
            'foto'     => 'required|array|min:1|max:10',
            'foto.*'   => 'image|mimes:jpg,jpeg,png|max:4096',
        ], [
            'peran.required'      => 'Jenis pemilik wajib dipilih.',
            'id_siswa.required_if' => 'Siswa wajib dipilih.',
            'id_guru.required_if'  => 'Guru wajib dipilih.',
            'exists'              => 'Pemilik tidak ditemukan.',
            'foto.required'       => 'Pilih minimal satu foto.',
            'foto.max'            => 'Maksimal 10 foto sekaligus.',
            'foto.*.image'        => 'Berkas harus berupa gambar.',
            'foto.*.mimes'        => 'Foto harus berformat JPG atau PNG.',
            'foto.*.max'          => 'Ukuran tiap foto maksimal 4 MB.',
        ]);

        $kolom    = $data['peran'] === 'siswa' ? 'id_siswa' : 'id_guru';
        $berhasil = 0;
        $gagal    = [];

        foreach ($request->file('foto') as $berkas) {
            $nama   = $berkas->getClientOriginalName();
            $binary = file_get_contents($berkas->getRealPath());

            // 1. Minta Flask mengambil face encoding
            $hasil = $this->face->encode($binary);

            if (! $hasil['ok']) {
                $gagal[] = $nama.' ('.$this->pesanGagal($hasil).')';

                if ($hasil['code'] === 'service_down') {
                    break; // layanan mati, percuma melanjutkan foto berikutnya
                }

                continue;
            }

            // 1b. Tolak jika wajah ini sudah terdaftar atas orang lain
            $duplikat = $this->pencocok->cariDuplikat($hasil['encoding'], $data['peran'], (int) $data[$kolom]);
            if ($duplikat) {
                $gagal[] = $nama.' (wajah sudah terdaftar atas nama '.$duplikat['nama'].')';

                continue;
            }

            // 2. Simpan foto di penyimpanan PRIVAT
            $ext  = $berkas->guessExtension() ?: 'jpg';
            $path = 'dataset/'.$data['peran'].'_'.$data[$kolom].'_'.now()->format('YmdHis').'_'.bin2hex(random_bytes(3)).'.'.$ext;
            Storage::disk('local')->put($path, $binary);

            // 3. Simpan encoding ke database
            DatasetWajah::create([
                $kolom           => $data[$kolom],
                'foto'           => $path,
                'face_encoding'  => json_encode($hasil['encoding']),
                'tanggal_upload' => now(),
            ]);

            $berhasil++;
        }

        $redirect = redirect()->route('admin.dataset.show', [
            'peran' => $data['peran'],
            'id'    => $data[$kolom],
        ]);

        if ($berhasil > 0) {
            $redirect->with('success', $berhasil.' foto berhasil disimpan.');
        }
        if ($gagal) {
            $redirect->with('error', 'Foto gagal: '.implode('; ', $gagal));
        }

        return $redirect;
    }

    /** Foto hanya bisa dilihat admin yang login (route berada di grup role:admin). */
    public function foto(DatasetWajah $dataset)
    {
        abort_unless(Storage::disk('local')->exists($dataset->foto), 404);

        return Storage::disk('local')->response($dataset->foto);
    }

    public function destroy(DatasetWajah $dataset)
    {
        $peran = $dataset->peran;
        $id = $peran === 'siswa' ? $dataset->id_siswa : $dataset->id_guru;
        Storage::disk('local')->delete($dataset->foto);
        $dataset->delete();

        $tujuan = $id === null
            ? route('admin.dataset.index')
            : route('admin.dataset.show', ['peran' => $peran, 'id' => $id]);

        return redirect($tujuan)->with('success', 'Sampel wajah dihapus.');
    }

    private function pesanGagal(array $hasil): string
    {
        return match ($hasil['code']) {
            'no_face'        => 'wajah tidak ditemukan',
            'multiple_faces' => 'lebih dari satu wajah',
            'service_down'   => 'layanan pengenalan wajah tidak dapat dihubungi',
            default          => $hasil['message'],
        };
    }
}