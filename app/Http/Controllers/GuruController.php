<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\Kelas;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GuruController extends Controller
{
    public function index(Request $request)
    {
        $query = Guru::with('kelas')->orderBy('nama');

        if ($request->filled('q')) {
            $kata = '%'.$request->q.'%';
            $query->where(fn ($w) => $w->where('nama', 'like', $kata)->orWhere('nip', 'like', $kata));
        }

        return view('guru_crud.index', ['daftar' => $query->paginate(20)->withQueryString()]);
    }

    public function create()
    {
        return view('guru_crud.form', [
            'guru' => new Guru(),
            'kelas' => $this->kelasTersedia(),
        ]);
    }

    public function store(Request $request)
    {
        Guru::create($this->validasi($request));

        return redirect()->route('admin.guru.index')->with('success', 'Data guru ditambahkan.');
    }

    public function edit(Guru $guru)
    {
        return view('guru_crud.form', [
            'guru' => $guru,
            'kelas' => $this->kelasTersedia($guru),
        ]);
    }

    public function update(Request $request, Guru $guru)
    {
        $data = $this->validasi($request, $guru);

        // password dikosongkan = password lama tetap dipakai
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $guru->update($data);

        return redirect()->route('admin.guru.index')->with('success', 'Data guru diperbarui.');
    }

    public function destroy(Guru $guru)
    {
        $guru->delete();

        return back()->with('success', 'Data guru dihapus.');
    }

    private function kelasTersedia(?Guru $guru = null)
    {
        return Kelas::where(function ($query) use ($guru) {
            $query->doesntHave('guru');
            if ($guru?->id_kelas) {
                $query->orWhere('id_kelas', $guru->id_kelas);
            }
        })->orderBy('tingkat')->orderBy('nama_kelas')->get();
    }

    private function validasi(Request $request, ?Guru $guru = null): array
    {
        return $request->validate([
            'nip' => ['nullable', 'regex:/^[0-9]+$/', 'max:30', Rule::unique('guru', 'nip')->ignore($guru?->id_guru, 'id_guru')],
            'nama' => 'required|string|max:150',
            'username' => ['required', 'alpha_dash', 'max:50',
                Rule::unique('guru', 'username')->ignore($guru?->id_guru, 'id_guru'),
                Rule::unique('admin', 'username')],
            'password' => [$guru ? 'nullable' : 'required', 'required_with:password_confirmation', 'string', 'min:6', 'max:100', 'confirmed'],
            'id_kelas' => ['nullable', 'integer', 'exists:kelas,id_kelas',
                Rule::unique('guru', 'id_kelas')->ignore($guru?->id_guru, 'id_guru')],
            'email'    => 'nullable|email|max:150',
            'no_hp'    => 'nullable|string|max:20',
        ], [
            'required'   => ':attribute wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'id_kelas.unique' => 'Kelas ini sudah memiliki wali kelas.',
            'id_kelas.exists' => 'Kelas tidak ditemukan.',
            'unique'     => ':attribute sudah digunakan.',
            'min'        => ':attribute minimal :min karakter.',
            'max'        => ':attribute terlalu panjang.',
            'email'      => 'Format :attribute tidak valid.',
            'alpha_dash' => ':attribute hanya boleh huruf, angka, strip, dan garis bawah.',
            'regex'      => ':attribute hanya boleh berisi angka.',
        ]);
    }
}