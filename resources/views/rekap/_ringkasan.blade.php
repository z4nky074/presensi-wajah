<div class="dashboard-stats" aria-label="Ringkasan presensi hari ini">
    @foreach ([
        ['key' => 'siswa_hadir', 'label' => 'Siswa hadir', 'icon' => 'users', 'late' => false],
        ['key' => 'siswa_terlambat', 'label' => 'Siswa terlambat', 'icon' => 'clock', 'late' => true],
        ['key' => 'guru_hadir', 'label' => 'Guru hadir', 'icon' => 'user', 'late' => false],
        ['key' => 'guru_terlambat', 'label' => 'Guru terlambat', 'icon' => 'clock', 'late' => true],
    ] as $stat)
        <div class="dashboard-stat {{ $stat['late'] ? 'is-late' : '' }}">
            <div class="stat-head">
                {{ $stat['label'] }}
                <span class="stat-icon {{ $stat['late'] ? 'amber' : '' }}">@include('partials.ui-icon', ['name' => $stat['icon']])</span>
            </div>
            <strong class="stat-number">{{ $ringkasan[$stat['key']] }}</strong>
            <span class="stat-desc">{{ $stat['late'] ? 'Melewati batas waktu' : 'Tepat waktu' }}</span>
        </div>
    @endforeach
</div>

<div class="card attendance-summary">
    <h2>Ringkasan kehadiran</h2>
    <div class="attendance-parts">
        @foreach (['siswa' => 'Siswa', 'guru' => 'Guru'] as $tipe => $label)
            @php
                $hadir = $ringkasan[$tipe.'_hadir'];
                $terlambat = $ringkasan[$tipe.'_terlambat'];
                $total = $hadir + $terlambat;
            @endphp
            <div>
                <div class="attendance-head"><strong>{{ $label }}</strong><span>{{ $total }} tercatat</span></div>
                <div class="attendance-track" role="img" aria-label="{{ $label }}: {{ $hadir }} hadir, {{ $terlambat }} terlambat">
                    <span style="width:{{ $total ? $hadir * 100 / $total : 0 }}%"></span>
                    <span class="late" style="width:{{ $total ? $terlambat * 100 / $total : 0 }}%"></span>
                </div>
                <div class="attendance-legend">
                    <span><i class="legend-dot"></i>Hadir {{ $hadir }}</span>
                    <span><i class="legend-dot late"></i>Terlambat {{ $terlambat }}</span>
                </div>
            </div>
        @endforeach
    </div>
</div>

<div class="card">
    <div class="section-head">
        <h2>Presensi terbaru hari ini</h2>
    </div>
    <form method="GET" action="{{ route(session('auth_role').'.dashboard') }}" class="searchbar">
        <div class="field">
            <label for="q">Cari presensi</label>
            <div class="search-input">
                @include('partials.ui-icon', ['name' => 'search'])
                <input id="q" type="search" name="q" value="{{ $q }}" placeholder="Nama / NIS / NIP">
            </div>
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
                <td class="cell-name">{{ $p->nama }}</td>
                <td>{{ $p->peran }}</td>
                <td>{{ $p->nama_kelas }}</td>
                <td>{{ $p->jam_masuk ? substr($p->jam_masuk, 0, 5) : '-' }}</td>
                <td>{{ $p->jam_pulang ? substr($p->jam_pulang, 0, 5) : '-' }}</td>
                <td><span class="attendance-status {{ $p->status === 'Hadir' ? 'present' : 'late' }}">{{ $p->status }}</span></td>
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
