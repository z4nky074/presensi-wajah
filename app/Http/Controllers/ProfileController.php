<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Guru;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile.edit', ['user' => $this->user($request)]);
    }

    public function update(Request $request)
    {
        $role = $request->session()->get('auth_role');
        $user = $this->user($request);
        $data = $role === 'admin'
            ? $this->validasiAdmin($request, $user)
            : $this->validasiGuru($request, $user);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $fotoLama = $user->foto_profil;
        if ($request->hasFile('foto_profil')) {
            $data['foto_profil'] = $request->file('foto_profil')->store('profile-photos', 'public');
        }

        $user->update($data);
        $request->session()->put([
            'auth_nama' => $user->nama,
            'auth_foto_profil' => $user->foto_profil,
        ]);

        if ($request->hasFile('foto_profil') && $fotoLama && str_starts_with($fotoLama, 'profile-photos/')) {
            Storage::disk('public')->delete($fotoLama);
        }

        return redirect()->route($role.'.dashboard')->with('success', 'Profil berhasil diperbarui.');
    }

    private function user(Request $request): Admin|Guru
    {
        $role = $request->session()->get('auth_role');

        return $role === 'admin'
            ? Admin::findOrFail($request->session()->get('auth_id'))
            : Guru::findOrFail($request->session()->get('auth_id'));
    }

    private function validasiAdmin(Request $request, Admin $admin): array
    {
        return $request->validate([
            'nama' => 'required|string|max:150',
            'username' => [
                'required',
                'alpha_dash',
                'max:50',
                Rule::unique('admin', 'username')->ignore($admin->id_admin, 'id_admin'),
                Rule::unique('guru', 'username'),
            ],
            'password' => ['nullable', 'required_with:password_confirmation', 'string', 'min:6', 'max:100', 'confirmed'],
            'foto_profil' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'email' => [
                'nullable',
                'email',
                'max:150',
                Rule::unique('admin', 'email')->ignore($admin->id_admin, 'id_admin'),
            ],
        ], ['password.confirmed' => 'Konfirmasi password tidak cocok.']);
    }

    private function validasiGuru(Request $request, Guru $guru): array
    {
        return $request->validate([
            'nip' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('guru', 'nip')->ignore($guru->id_guru, 'id_guru'),
            ],
            'nama' => 'required|string|max:150',
            'username' => [
                'required',
                'alpha_dash',
                'max:50',
                Rule::unique('guru', 'username')->ignore($guru->id_guru, 'id_guru'),
                Rule::unique('admin', 'username'),
            ],
            'password' => ['nullable', 'required_with:password_confirmation', 'string', 'min:6', 'max:100', 'confirmed'],
            'foto_profil' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'email' => 'nullable|email|max:150',
            'no_hp' => 'nullable|string|max:20',
        ], ['password.confirmed' => 'Konfirmasi password tidak cocok.']);
    }
}
