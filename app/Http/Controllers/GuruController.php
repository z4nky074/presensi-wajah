<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\Kelas;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GuruController extends Controller
{
    /**
     * Menampilkan daftar seluruh guru.
     */
    public function index(Request $request)
    {
        $query = Guru::with('kelasWali')
            ->orderBy('nama');

        if ($request->filled('q')) {
            $kata = '%' . $request->q . '%';

            $query->where(function ($w) use ($kata) {
                $w->where('nama', 'like', $kata)
                    ->orWhere('nip', 'like', $kata);
            });
        }

        return view('guru_crud.index', [
            'daftar' => $query->paginate(20)->withQueryString(),
        ]);
    }

    /**
     * Menampilkan form tambah guru.
     */
    public function create()
    {
        return view('guru_crud.form', [
            'guru' => new Guru(),
            'kelasList' => Kelas::orderBy('nama_kelas')->get(),
        ]);
    }

    /**
     * Menyimpan data guru baru.
     */
    public function store(Request $request)
    {
        $data = $request->validate($this->aturanValidasi());

        if ($data['jenis_guru'] !== 'wali_kelas') {
            $data['id_kelas'] = null;
        }

        Guru::create($data);

        return redirect()
            ->route('admin.guru.index')
            ->with('success', 'Data guru berhasil ditambahkan.');
    }

    /**
     * Menampilkan form edit guru.
     */
    public function edit(Guru $guru)
    {
        return view('guru_crud.form', [
            'guru' => $guru,
            'kelasList' => Kelas::orderBy('nama_kelas')->get(),
        ]);
    }

    /**
     * Memperbarui data guru.
     */
    public function update(Request $request, Guru $guru)
    {
        $data = $request->validate(
            $this->aturanValidasi($guru)
        );

        // Password hanya diperbarui jika diisi.
        if (empty($data['password'])) {
            unset($data['password']);
        }

        if ($data['jenis_guru'] !== 'wali_kelas') {
            $data['id_kelas'] = null;
        }

        $guru->update($data);

        return redirect()
            ->route('admin.guru.index')
            ->with('success', 'Data guru berhasil diperbarui.');
    }

    /**
     * Menghapus data guru dengan pemeriksaan relasi.
     */
    public function destroy(Guru $guru)
    {
        if ($guru->dataset()->exists() || $guru->presensi()->exists()) {
            return back()->with(
                'error',
                'Guru masih memiliki Dataset Wajah atau riwayat presensi. Data tidak dapat dihapus.'
            );
        }

        $guru->delete();

        return back()->with(
            'success',
            'Data guru berhasil dihapus.'
        );
    }

    /**
     * Aturan validasi data guru.
     */
    private function aturanValidasi(?Guru $guru = null): array
    {
        return [
            'nip' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('guru', 'nip')
                    ->ignore($guru?->id_guru, 'id_guru'),
            ],

            'nama' => 'required|string|max:150',

            'username' => [
                'required',
                'string',
                'max:50',
                Rule::unique('guru', 'username')
                    ->ignore($guru?->id_guru, 'id_guru'),
            ],

            'password' => $guru
                ? 'nullable|string'
                : 'required|string',

            'email' => 'nullable|email|max:255',

            'no_hp' => 'nullable|string|max:20',

            'jenis_guru' => 'required|in:guru_mapel,wali_kelas',

            'id_kelas' => [
                'required_if:jenis_guru,wali_kelas',
                'nullable',
                'exists:kelas,id_kelas',
            ],
        ];
    }
}
