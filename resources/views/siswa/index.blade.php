@extends('layouts.app')
@section('title', 'Data Siswa')
@section('content')
<div class="topbar">
    <div>
        <h1>Data Siswa</h1>
        <p class="muted">Kelola data siswa yang terdaftar.</p>
    </div>
    <a class="btn" href="{{ route('admin.siswa.create') }}"> @include('partials.ui-icon', ['name' => 'plus']) Tambah Siswa</a>
</div>
<div class="card">
    <div class="section-head"><h2>Daftar Siswa</h2></div>
    <form method="GET" class="searchbar">
        <div class="field">
            <label for="q">Cari (NIS / nama)</label>
            <div class="search-input">
                @include('partials.ui-icon', ['name' => 'search'])
                <input type="search" id="q" name="q" value="{{ request('q') }}" placeholder="Cari siswa">
            </div>
        </div>
        <div class="field">
            <label for="id_kelas">Kelas</label>
            <select id="id_kelas" name="id_kelas">
                <option value="">Semua kelas</option>
                @foreach ($kelas as $k)
                    <option value="{{ $k->id_kelas }}" @selected(request('id_kelas') == $k->id_kelas)>{{ $k->nama_kelas }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn" type="submit">Filter</button>
    </form>

    <div class="table-scroll">
    <table>
        <thead><tr><th>NIS</th><th>Nama</th><th>L/P</th><th>Kelas</th><th></th></tr></thead>
        <tbody>
        @forelse ($daftar as $s)
            <tr>
                <td>{{ $s->nis }}</td>
                <td class="cell-name">{{ $s->nama }}</td>
                <td>{{ $s->jenis_kelamin }}</td>
                <td>{{ $s->kelas->nama_kelas }}</td>
                <td>
                    <div class="table-actions">
                    <a class="btn sec sm" href="{{ route('admin.siswa.edit', $s) }}">Ubah</a>
                    <form method="POST" action="{{ route('admin.siswa.destroy', $s) }}" style="display:inline"
                          onsubmit="return confirm('Hapus siswa {{ $s->nama }}?')">
                        @csrf @method('DELETE')
                        <button class="btn danger sm">Hapus</button>
                    </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">Tidak ada data siswa.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    <div class="pager">{{ $daftar->links() }}</div>
</div>
@endsection