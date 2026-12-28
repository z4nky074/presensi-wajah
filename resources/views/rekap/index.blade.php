@extends('layouts.app')
@section('title', 'Rekap Presensi')
@section('content')
<div class="topbar">
    <div>
        <h1>Rekap Presensi</h1>
        <div class="muted">Presensi siswa dan guru yang sudah tercatat lewat kamera. Halaman ini hanya untuk melihat.</div>
    </div>
</div>

<div class="card rekap-filters">
    <div class="section-head"><h2>Filter rekap</h2></div>
    <form method="GET" action="{{ route('rekap.index') }}">
        <div class="grid2">
            <div class="field">
                <label for="q">Cari presensi</label>
                <div class="search-input">
                    @include('partials.ui-icon', ['name' => 'search'])
                    <input type="search" id="q" name="q" value="{{ $filter['q'] ?? '' }}" placeholder="Nama / NIS / NIP">
                </div>
                @error('q') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label for="dari">Dari tanggal</label>
                <input type="date" id="dari" name="dari" value="{{ $dari }}">
                @error('dari') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label for="sampai">Sampai tanggal</label>
                <input type="date" id="sampai" name="sampai" value="{{ $sampai }}">
                @error('sampai') <div class="err">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label for="peran">Peran</label>
                <select id="peran" name="peran">
                    <option value="">Semua</option>
                    <option value="siswa" @selected(($filter['peran'] ?? '') === 'siswa')>Siswa</option>
                    <option value="guru" @selected(($filter['peran'] ?? '') === 'guru')>Guru</option>
                </select>
            </div>
            <div class="field">
                <label for="id_kelas">Kelas (sesuai peran)</label>
                <select id="id_kelas" name="id_kelas">
                    <option value="">Semua</option>
                    @foreach ($kelas as $k)
                        <option value="{{ $k->id_kelas }}" @selected((int) ($filter['id_kelas'] ?? 0) === $k->id_kelas)>{{ $k->nama_kelas }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Semua</option>
                    <option value="Hadir" @selected(($filter['status'] ?? '') === 'Hadir')>Hadir</option>
                    <option value="Terlambat" @selected(($filter['status'] ?? '') === 'Terlambat')>Terlambat</option>
                </select>
            </div>
        </div>
        <div class="rekap-actions">
        <button class="btn" type="submit">Terapkan</button>
        <a class="btn sec" href="{{ route('rekap.index') }}">Hari ini</a>
        @if ($bolehExport)
            <button class="btn sec" type="submit" formaction="{{ route('rekap.export') }}">Export CSV</button>
            <button class="btn" type="submit" formaction="{{ route('rekap.export.excel') }}">Export Excel (.xlsx)</button>
        @endif
        </div>
        @if ($bolehExport)
            <p class="muted" style="margin-bottom:0">
                @if (session('auth_role') === 'guru')
                    Export hanya untuk siswa kelas binaan sendiri. Pilih peran Siswa atau Semua dan kelas sendiri atau Semua.
                @else
                    Export mengikuti filter formulir. Pilih peran Siswa atau Guru; pilihan Semua mengekspor siswa.
                @endif
            </p>
        @else
            <p class="muted" style="margin-bottom:0">Export CSV dan Excel tersedia untuk guru yang telah ditempatkan pada kelas.</p>
        @endif
    </form>
</div>

<div class="card">
    <div class="section-head"><h2>Daftar presensi</h2></div>
    <div class="table-scroll">
    <table>
        <thead>
            <tr><th>Tanggal</th><th>Nama</th><th>Peran</th><th>Kelas</th><th>Masuk</th><th>Pulang</th><th>Status</th><th>Keterlambatan</th></tr>
        </thead>
        <tbody>
        @forelse ($daftar as $p)
            <tr>
                <td>{{ $p->tanggal->format('d-m-Y') }}</td>
                <td class="cell-name">{{ $p->nama }}</td>
                <td>{{ $p->peran }}</td>
                <td>{{ $p->nama_kelas }}</td>
                <td>{{ $p->jam_masuk ? substr($p->jam_masuk, 0, 5) : '-' }}</td>
                <td>{{ $p->jam_pulang ? substr($p->jam_pulang, 0, 5) : '-' }}</td>
                <td><span class="attendance-status {{ $p->status === 'Hadir' ? 'present' : 'late' }}">{{ $p->status }}</span></td>
                <td>{{ $p->durasi_keterlambatan }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted">Tidak ada data presensi pada filter ini.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    <div class="pager">{{ $daftar->links() }}</div>
</div>
@endsection
