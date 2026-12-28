@extends('layouts.app')
@section('title', 'Data Guru')
@section('content')
<div class="topbar">
    <div>
        <h1>Data Guru</h1>
        <p class="muted">Kelola data guru yang terdaftar.</p>
    </div>
    <a class="btn" href="{{ route('admin.guru.create') }}"> @include('partials.ui-icon', ['name' => 'plus']) Tambah Guru</a>
</div>
<div class="card">
    <div class="section-head"><h2>Daftar Guru</h2></div>
    <form method="GET" class="searchbar">
        <div class="field">
            <label for="q">Cari (NIP / nama)</label>
            <div class="search-input">
                @include('partials.ui-icon', ['name' => 'search'])
                <input type="search" id="q" name="q" value="{{ request('q') }}" placeholder="Cari guru">
            </div>
        </div>
        <button class="btn" type="submit">Filter</button>
    </form>

    <div class="table-scroll">
    <table>
        <thead><tr><th>NIP</th><th>Nama</th><th>Username</th><th>No. HP</th><th>Kelas</th><th></th></tr></thead>
        <tbody>
        @forelse ($daftar as $g)
            <tr>
                <td>{{ $g->nip ?? '-' }}</td>
                <td class="cell-name">{{ $g->nama }}</td>
                <td>{{ $g->username }}</td>
                <td>{{ $g->no_hp ?? '-' }}</td>
                <td>{{ $g->kelas?->nama_kelas ?? '-' }}</td>
                <td>
                    <div class="table-actions">
                    <a class="btn sec sm" href="{{ route('admin.guru.edit', $g) }}">Ubah</a>
                    <form method="POST" action="{{ route('admin.guru.destroy', $g) }}" style="display:inline"
                          onsubmit="return confirm('Hapus guru {{ $g->nama }}?')">
                        @csrf @method('DELETE')
                        <button class="btn danger sm">Hapus</button>
                    </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">Tidak ada data guru.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    <div class="pager">{{ $daftar->links() }}</div>
</div>
@endsection