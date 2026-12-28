@extends('layouts.app')
@section('title', 'Data Kelas')
@section('content')
<div class="topbar">
    <div>
        <h1>Data Kelas</h1>
        <p class="muted">Kelola kelas dan tingkat pendidikan.</p>
    </div>
    <a class="btn" href="{{ route('admin.kelas.create') }}"> @include('partials.ui-icon', ['name' => 'plus']) Tambah Kelas</a>
</div>
<div class="card">
    <div class="section-head"><h2>Daftar Kelas</h2></div>
<form method="GET" action="{{ route('admin.kelas.index') }}" class="searchbar">
    <div class="field">
        <label for="q">Cari kelas</label>
        <div class="search-input">
            @include('partials.ui-icon', ['name' => 'search'])
            <input id="q" name="q" type="search" value="{{ $q }}" placeholder="Nama kelas, tingkat, jurusan, atau wali kelas">
        </div>
        @error('q') <div class="err">{{ $message }}</div> @enderror
    </div>
    <button class="btn" type="submit">Cari</button>
    <a class="btn sec" href="{{ route('admin.kelas.index') }}">Reset</a>
</form>
<div class="table-scroll">
<table>
    <thead><tr><th>Kelas</th><th>Tingkat</th><th>Jurusan</th><th>Wali Kelas</th><th>Siswa</th><th></th></tr></thead>
    <tbody>
    @forelse ($daftar as $k)
        <tr>
            <td class="cell-name">{{ $k->nama_kelas }}</td>
            <td>{{ $k->tingkat }}</td>
            <td>{{ $k->jurusan }}</td>
            <td>{{ $k->guru?->nama ?? '-' }}
                @if (!$k->guru && $k->wali_kelas)
                    <span class="muted"> (data lama: {{ $k->wali_kelas }})</span>
                @endif</td>
            <td>{{ $k->siswa_count }}</td>
            <td>
                <div class="table-actions">
                <a class="btn sec sm" href="{{ route('admin.kelas.edit', $k) }}">Ubah</a>
                <form method="POST" action="{{ route('admin.kelas.destroy', $k) }}" style="display:inline"
                      onsubmit="return confirm('Hapus kelas {{ $k->nama_kelas }}?')">
                    @csrf @method('DELETE')
                    <button class="btn danger sm">Hapus</button>
                </form>
                </div>
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="muted">{{ $q !== '' ? 'Kelas tidak ditemukan.' : 'Belum ada data kelas.' }}</td></tr>
    @endforelse
    </tbody>
</table>
</div>
</div>
@endsection