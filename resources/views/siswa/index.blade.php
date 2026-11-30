
@extends('layouts.app')

@section('title', 'Data Siswa')

@section('content')
<div class="topbar">
    <h1>Data Siswa</h1>
    <a class="btn" href="{{ route('admin.siswa.create') }}">+ Tambah Siswa</a>
</div>

<div class="card">
    <form method="GET" action="{{ route('admin.siswa.index') }}"
          style="display:flex;gap:10px;margin-bottom:18px;flex-wrap:wrap">

        <input type="text" name="q" value="{{ request('q') }}"
               placeholder="Cari NIS atau nama siswa..." style="flex:1;min-width:200px">

        <select name="id_kelas" style="min-width:160px">
            <option value="">Semua Kelas</option>
            @foreach ($kelas as $k)
                <option value="{{ $k->id_kelas }}"
                    @selected(request('id_kelas') == $k->id_kelas)>
                    {{ $k->nama_kelas }}
                </option>
            @endforeach
        </select>

        <button class="btn" type="submit">Cari</button>
        <a class="btn sec" href="{{ route('admin.siswa.index') }}">Reset</a>
    </form>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>NIS</th>
                <th>Nama Siswa</th>
                <th>Jenis Kelamin</th>
                <th>Kelas</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftar as $index => $siswa)
                <tr>
                    <td>{{ $daftar->firstItem() + $index }}</td>
                    <td>{{ $siswa->nis }}</td>
                    <td>{{ $siswa->nama }}</td>
                    <td>{{ $siswa->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</td>
                    <td>{{ $siswa->kelas?->nama_kelas ?? '-' }}</td>
                    <td>
                        <a class="btn sec sm"
                           href="{{ route('admin.siswa.edit', $siswa) }}">Ubah</a>

                        <form method="POST"
                              action="{{ route('admin.siswa.destroy', $siswa) }}"
                              style="display:inline"
                              onsubmit="return confirm('Hapus data siswa {{ $siswa->nama }}?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn danger sm" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="muted">Belum ada data siswa.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top:18px">
        {{ $daftar->links() }}
    </div>
</div>
@endsection
