@extends('layouts.app')
@section('title', 'Dataset Wajah')
@section('content')
<div class="topbar dataset-topbar">
    <div>
        <h1>Dataset Wajah</h1>
        <p class="muted">Kelola sampel wajah guru dan siswa dalam folder masing-masing. Disarankan {{ $min }}–5 foto per orang dengan sudut dan pencahayaan berbeda.</p>
    </div>
</div>

<div class="dataset-stats" aria-label="Ringkasan kelengkapan dataset">
    <div class="dataset-stat">
        <span>Total pemilik</span>
        <strong>{{ $ringkasan['total'] }}</strong>
    </div>
    <div class="dataset-stat dataset-stat-complete">
        <span>Dataset lengkap</span>
        <strong>{{ $ringkasan['lengkap'] }}</strong>
        <small>Minimal {{ $min }} foto</small>
    </div>
    <div class="dataset-stat dataset-stat-partial">
        <span>Perlu tambahan</span>
        <strong>{{ $ringkasan['kurang'] }}</strong>
        <small>1–{{ $min - 1 }} foto</small>
    </div>
    <div class="dataset-stat dataset-stat-empty">
        <span>Belum ada foto</span>
        <strong>{{ $ringkasan['kosong'] }}</strong>
    </div>
</div>
<div class="card dataset-library">
    <div class="dataset-section-head">
        <h2>Folder dataset</h2>
        <span class="muted">{{ $folder->total() }} orang</span>
    </div>
    <form method="GET" action="{{ route('admin.dataset.index') }}" class="dataset-filters">
        <div class="field dataset-search">
            <label for="dataset-q">Cari pemilik</label>
            <input id="dataset-q" type="search" name="q" value="{{ $filter['q'] ?? '' }}" maxlength="100" placeholder="Nama, NIS atau NIP">
        </div>
        <div class="field">
            <label for="dataset-peran">Peran</label>
            <select id="dataset-peran" name="peran">
                <option value="">Semua peran</option>
                <option value="siswa" @selected(($filter['peran'] ?? '') === 'siswa')>Siswa</option>
                <option value="guru" @selected(($filter['peran'] ?? '') === 'guru')>Guru</option>
            </select>
        </div>
        <div class="field">
            <label for="dataset-kelas">Kelas</label>
            <select id="dataset-kelas" name="id_kelas">
                <option value="">Semua kelas</option>
                @foreach ($kelas as $k)
                    <option value="{{ $k->id_kelas }}" @selected(($filter['id_kelas'] ?? '') == $k->id_kelas)>{{ $k->nama_kelas }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="dataset-status">Kelengkapan</label>
            <select id="dataset-status" name="status">
                <option value="">Semua status</option>
                <option value="lengkap" @selected(($filter['status'] ?? '') === 'lengkap')>Lengkap</option>
                <option value="kurang" @selected(($filter['status'] ?? '') === 'kurang')>Perlu tambahan</option>
                <option value="kosong" @selected(($filter['status'] ?? '') === 'kosong')>Belum ada foto</option>
            </select>
        </div>
        <div class="dataset-filter-actions">
            <button class="btn" type="submit">Terapkan</button>
            <a class="btn sec" href="{{ route('admin.dataset.index') }}">Reset</a>
        </div>
    </form>
    @error('q') <p class="err">{{ $message }}</p> @enderror
    @error('peran') <p class="err">{{ $message }}</p> @enderror
    @error('id_kelas') <p class="err">{{ $message }}</p> @enderror
    @error('status') <p class="err">{{ $message }}</p> @enderror

    <div class="dataset-grid">
        @forelse ($folder as $f)
            <a class="dataset-folder" href="{{ route('admin.dataset.show', ['peran' => $f['peran'], 'id' => $f['id']]) }}">
                <div class="dataset-folder-cover">
                    <span class="dataset-folder-icon" aria-hidden="true"></span>
                    @if ($f['sampul_id'])
                        <div class="dataset-cover-photo">
                            <img src="{{ route('admin.dataset.foto', $f['sampul_id']) }}" alt="" loading="lazy">
                        </div>
                    @else
                        <span class="dataset-cover-empty" aria-hidden="true">{{ mb_strtoupper(mb_substr($f['nama'], 0, 1)) }}</span>
                    @endif
                    <span class="dataset-photo-count">{{ $f['jumlah'] }} foto</span>
                </div>
                <div class="dataset-folder-info">
                    <h3>{{ $f['nama'] }}</h3>
                    <p class="muted">{{ ucfirst($f['peran']) }}{{ $f['kelas'] !== '-' ? ' · '.$f['kelas'] : '' }}</p>
                    @if ($f['nomor'] !== '')
                        <p class="dataset-number">{{ $f['peran'] === 'siswa' ? 'NIS' : 'NIP' }}: {{ $f['nomor'] }}</p>
                    @endif
                    <div class="dataset-completion">
                        <span class="dataset-status dataset-status-{{ $f['status'] }}">{{ ['lengkap' => 'Lengkap', 'kurang' => 'Perlu tambahan', 'kosong' => 'Kosong'][$f['status']] }}</span>
                        <span class="dataset-open">Buka folder <span aria-hidden="true">→</span></span>
                    </div>
                    <div class="dataset-progress" role="progressbar" aria-label="Kelengkapan sampel" aria-valuemin="0" aria-valuemax="{{ $min }}" aria-valuenow="{{ min($f['jumlah'], $min) }}">
                        <div class="dataset-progress-{{ $f['status'] }}" style="width:{{ min(100, $f['jumlah'] * 100 / $min) }}%"></div>
                    </div>
                </div>
            </a>
        @empty
            <div class="dataset-empty">
                <span class="dataset-folder-icon" aria-hidden="true"></span>
                <h3>{{ $ringkasan['total'] ? 'Tidak ada folder yang cocok' : 'Belum ada data siswa atau guru' }}</h3>
                <p class="muted">{{ $ringkasan['total'] ? 'Ubah pencarian atau filter untuk menemukan pemilik dataset.' : 'Tambahkan siswa atau guru terlebih dahulu untuk membuat folder dataset.' }}</p>
                @if ($ringkasan['total'])
                    <a href="{{ route('admin.dataset.index') }}" class="btn sec">Tampilkan semua</a>
                @endif
            </div>
        @endforelse
    </div>
    <div class="pager">{{ $folder->links() }}</div>
</div>
@endsection
