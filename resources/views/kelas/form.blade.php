@extends('layouts.app')
@section('title', $kelas->exists ? 'Ubah Kelas' : 'Tambah Kelas')
@section('content')
<div class="topbar"><h1>{{ $kelas->exists ? 'Ubah' : 'Tambah' }} Kelas</h1></div>
<div class="card form-card">
<form method="POST" action="{{ $kelas->exists ? route('admin.kelas.update', $kelas) : route('admin.kelas.store') }}">
    @csrf
    @if ($kelas->exists) @method('PUT') @endif
    <div class="grid2">
        <div class="field">
            <label>Nama Kelas <span class="required-mark" aria-hidden="true">*</span></label>
            <input name="nama_kelas" value="{{ old('nama_kelas', $kelas->nama_kelas) }}" placeholder="contoh: X TKJ 1" required>
            @error('nama_kelas') <div class="err">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label>Tingkat <span class="required-mark" aria-hidden="true">*</span></label>
            <select name="tingkat" required>
                <option value="">- pilih tingkat -</option>
                @foreach (['X', 'XI', 'XII'] as $t)
                    <option value="{{ $t }}" @selected(old('tingkat', $kelas->tingkat) === $t)>{{ $t }}</option>
                @endforeach
            </select>
            @error('tingkat') <div class="err">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label>Jurusan <span class="required-mark" aria-hidden="true">*</span></label>
            <input name="jurusan" value="{{ old('jurusan', $kelas->jurusan) }}" required>
            @error('jurusan') <div class="err">{{ $message }}</div> @enderror
        </div>

    </div>
    <p class="muted"><span class="required-mark">*</span> Wajib diisi.</p>
    <div class="form-actions">
    <button class="btn" type="submit">Simpan</button>
    <a class="btn sec" href="{{ route('admin.kelas.index') }}">Batal</a>
    </div>
</form>
</div>
@endsection