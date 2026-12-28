<div class="muted" style="margin-bottom:.6rem">Presensi hari ini ({{ \Carbon\Carbon::parse($tanggal)->format('d-m-Y') }})</div>
<div class="grid2">
    <div class="card">
        <div class="muted">Siswa</div>
        <div style="font-size:1.6rem;font-weight:700">{{ $ringkasan['siswa_hadir'] + $ringkasan['siswa_terlambat'] }}</div>
        <div class="muted">Hadir {{ $ringkasan['siswa_hadir'] }} &middot; Terlambat {{ $ringkasan['siswa_terlambat'] }}</div>
    </div>
    <div class="card">
        <div class="muted">Guru</div>
        <div style="font-size:1.6rem;font-weight:700">{{ $ringkasan['guru_hadir'] + $ringkasan['guru_terlambat'] }}</div>
        <div class="muted">Hadir {{ $ringkasan['guru_hadir'] }} &middot; Terlambat {{ $ringkasan['guru_terlambat'] }}</div>
    </div>
</div>

<div class="card">
    <div class="topbar" style="margin-bottom:.6rem">
        <strong>Presensi terbaru hari ini</strong>
        <a class="btn sec sm" href="{{ route('rekap.index', ['q' => $q, 'peran' => $peran]) }}">Lihat semua</a>
    </div>
    <form method="GET" action="{{ route(session('auth_role').'.dashboard') }}" class="searchbar">
        <div class="field">
            <label for="q">Cari presensi</label>
            <input id="q" type="search" name="q" value="{{ $q }}" placeholder="Nama / NIS / NIP">
            @error('q') <div class="err">{{ $message }}</div> @enderror
        </div>
        <div class="field filter-role">
            <label for="peran">Peran</label>
            <select id="peran" name="peran">
                <option value="">Semua</option>
                <option value="siswa" @selected($peran === 'siswa')>Siswa</option>
                <option value="guru" @selected($peran === 'guru')>Guru</option>
            </select>
            @error('peran') <div class="err">{{ $message }}</div> @enderror
        </div>
        <button class="btn" type="submit">Cari</button>
        <a class="btn sec" href="{{ route(session('auth_role').'.dashboard') }}">Reset</a>
    </form>
    <div class="table-scroll">
    <table>
        <thead><tr><th>Nama</th><th>Peran</th><th>Kelas</th><th>Masuk</th><th>Pulang</th><th>Status</th><th>Keterlambatan</th></tr></thead>
        <tbody>
        @forelse ($terbaru as $p)
            <tr>
                <td>{{ $p->nama }}</td>
                <td>{{ $p->peran }}</td>
                <td>{{ $p->nama_kelas }}</td>
                <td>{{ $p->jam_masuk ? substr($p->jam_masuk, 0, 5) : '-' }}</td>
                <td>{{ $p->jam_pulang ? substr($p->jam_pulang, 0, 5) : '-' }}</td>
                <td>{{ $p->status }}</td>
                <td>{{ $p->durasi_keterlambatan }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">Tidak ada presensi yang sesuai.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    <div class="pager">{{ $terbaru->links() }}</div>
</div>
