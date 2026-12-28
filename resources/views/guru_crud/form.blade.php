@extends('layouts.app')
@section('title', $guru->exists ? 'Ubah Guru' : 'Tambah Guru')
@section('content')
<div class="topbar"><h1>{{ $guru->exists ? 'Ubah' : 'Tambah' }} Guru</h1></div>
<div class="card form-card">
<form method="POST" action="{{ $guru->exists ? route('admin.guru.update', $guru) : route('admin.guru.store') }}" autocomplete="off">
    @csrf
    @if ($guru->exists) @method('PUT') @endif
    <div class="grid2">
        <div class="field">
            <label>NIP</label>
            <input name="nip" value="{{ old('nip', $guru->nip) }}">
            @error('nip') <div class="err">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label>Nama Lengkap <span class="required-mark" aria-hidden="true">*</span></label>
            <input name="nama" value="{{ old('nama', $guru->nama) }}" required>
            @error('nama') <div class="err">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label>Username <span class="required-mark" aria-hidden="true">*</span></label>
            <input name="username" value="{{ old('username', $guru->username) }}" required>
            @error('username') <div class="err">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label>Password @if (!$guru->exists)<span class="required-mark" aria-hidden="true">*</span>@else (kosongkan jika tidak diubah) @endif</label>
            <input type="password" name="password" autocomplete="new-password" {{ $guru->exists ? '' : 'required' }}>
            @error('password') <div class="err">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label>Konfirmasi Password @if (!$guru->exists)<span class="required-mark" aria-hidden="true">*</span>@endif</label>
            <input type="password" name="password_confirmation" autocomplete="new-password" {{ $guru->exists ? '' : 'required' }}>
            @error('password_confirmation') <div class="err">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label for="id_kelas">Penempatan Kelas (Wali Kelas)</label>
            <select name="id_kelas" id="id_kelas">
                <option value="">- tidak ditempatkan -</option>
                @foreach ($kelas as $k)
                    <option value="{{ $k->id_kelas }}" @selected((string) old('id_kelas', $guru->id_kelas) === (string) $k->id_kelas)>{{ $k->nama_kelas }}</option>
                @endforeach
            </select>
            @if ($kelas->isEmpty())
                <div class="muted">Belum ada kelas yang tersedia. Buat kelas terlebih dahulu atau lepaskan wali kelas yang lama.</div>
            @endif
            @error('id_kelas') <div class="err">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label>Email</label>
            <input type="email" name="email" value="{{ old('email', $guru->email) }}">
            @error('email') <div class="err">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label>No. HP</label>
            <input name="no_hp" value="{{ old('no_hp', $guru->no_hp) }}">
            @error('no_hp') <div class="err">{{ $message }}</div> @enderror
        </div>
    </div>
    <p class="muted"><span class="required-mark">*</span> Wajib diisi.</p>
    <div class="form-actions">
    <button class="btn" type="submit">Simpan</button>
    <a class="btn sec" href="{{ route('admin.guru.index') }}">Batal</a>
    </div>
</form>
</div>
@endsection