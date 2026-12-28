@extends('layouts.app')
@section('title', 'Edit Profil')
@section('content')
<div class="topbar"><h1>Edit Profil</h1></div>
<div class="card form-card">
    <div class="section-head"><h2>Informasi profil</h2></div>
<form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" autocomplete="off">
    @csrf
    @method('PUT')
    <div class="field profile-photo-field">
        <label for="foto_profil">Foto Profil</label>
        <div class="profile-photo-preview">
            @if ($user->foto_profil)
                <img src="{{ asset('storage/'.$user->foto_profil) }}" alt="Foto profil saat ini">
            @else
                <span>Belum ada foto</span>
            @endif
        </div>
        <input id="foto_profil" type="file" name="foto_profil" accept="image/jpeg,image/png,image/webp">
        <div class="muted">JPG, PNG, atau WEBP; maksimal 2 MB. Kosongkan jika tidak ingin mengganti foto.</div>
        @error('foto_profil') <div class="err">{{ $message }}</div> @enderror
    </div>
    <div class="grid2">
        @if (session('auth_role') === 'guru')
            <div class="field">
                <label>NIP</label>
                <input name="nip" value="{{ old('nip', $user->nip) }}">
                @error('nip') <div class="err">{{ $message }}</div> @enderror
            </div>
        @endif
        <div class="field">
            <label>Nama Lengkap</label>
            <input name="nama" value="{{ old('nama', $user->nama) }}" required>
            @error('nama') <div class="err">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label>Username</label>
            <input name="username" value="{{ old('username', $user->username) }}" required>
            @error('username') <div class="err">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label>Password (kosongkan jika tidak diubah)</label>
            <input type="password" name="password" autocomplete="new-password">
            @error('password') <div class="err">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label>Konfirmasi Password (jika diubah)</label>
            <input type="password" name="password_confirmation" autocomplete="new-password">
            @error('password_confirmation') <div class="err">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label>Email</label>
            <input type="email" name="email" value="{{ old('email', $user->email) }}">
            @error('email') <div class="err">{{ $message }}</div> @enderror
        </div>
        @if (session('auth_role') === 'guru')
            <div class="field">
                <label>No. HP</label>
                <input name="no_hp" value="{{ old('no_hp', $user->no_hp) }}">
                @error('no_hp') <div class="err">{{ $message }}</div> @enderror
            </div>
        @endif
    </div>
    <div class="form-actions">
    <button class="btn" type="submit">Simpan Profil</button>
    <a class="btn sec" href="{{ session('auth_role') === 'admin' ? route('admin.dashboard') : route('guru.dashboard') }}">Batal</a>
    </div>
</form>
</div>
@endsection
