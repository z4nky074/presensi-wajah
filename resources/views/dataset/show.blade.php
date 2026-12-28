@extends('layouts.app')
@section('title', 'Folder Dataset - '.$folder['nama'])
@section('content')
<div class="dataset-breadcrumb">
    <a href="{{ route('admin.dataset.index') }}">Dataset Wajah</a>
    <span aria-hidden="true">/</span>
    <span>{{ $folder['nama'] }}</span>
</div>
<div class="card dataset-owner-card">
    <span class="dataset-folder-icon" aria-hidden="true"></span>
    <div class="dataset-owner-info">
        <h1>{{ $folder['nama'] }}</h1>
        <p class="muted">{{ ucfirst($folder['peran']) }}{{ $folder['kelas'] !== '-' ? ' · '.$folder['kelas'] : '' }}{{ $folder['nomor'] !== '' ? ' · '.($folder['peran'] === 'siswa' ? 'NIS: ' : 'NIP: ').$folder['nomor'] : '' }}</p>
    </div>
    <div class="dataset-owner-status">
        <strong>{{ $folder['jumlah'] }} foto</strong>
        <span class="dataset-status dataset-status-{{ $folder['status'] }}">{{ ['lengkap' => 'Lengkap', 'kurang' => 'Perlu tambahan', 'kosong' => 'Kosong'][$folder['status']] }}</span>
        <div class="dataset-progress" role="progressbar" aria-label="Kelengkapan sampel" aria-valuemin="0" aria-valuemax="{{ $min }}" aria-valuenow="{{ min($folder['jumlah'], $min) }}">
            <div class="dataset-progress-{{ $folder['status'] }}" style="width:{{ min(100, $folder['jumlah'] * 100 / $min) }}%"></div>
        </div>
    </div>
    <a href="{{ route('admin.dataset.index') }}" class="btn sec">Kembali</a>
</div>

<div class="card dataset-upload">
    <h2>Tambah sampel wajah</h2>
    <p class="muted">Foto akan disimpan untuk {{ $folder['nama'] }}. Disarankan {{ $min }}–5 foto yang jelas dengan sudut berbeda.</p>
    <form method="POST" action="{{ route('admin.dataset.store') }}" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="peran" value="{{ $folder['peran'] }}">
        <input type="hidden" name="{{ 'id_'.$folder['peran'] }}" value="{{ $folder['id'] }}">
        <div class="field">
            <label for="dataset-files">Pilih foto <span class="required-mark">*</span></label>
            <input id="dataset-files" type="file" name="foto[]" accept="image/jpeg,image/png" multiple required>
            <div class="muted dataset-upload-hint">JPG atau PNG · Maks. 4 MB per foto · Maks. 10 foto sekali unggah. Gunakan Ctrl atau Shift untuk memilih beberapa foto.</div>
            <p id="dataset-file-info" class="muted" aria-live="polite"></p>
            @error('foto') <div class="err">{{ $message }}</div> @enderror
            @error('foto.*') <div class="err">{{ $message }}</div> @enderror
            @error('peran') <div class="err">{{ $message }}</div> @enderror
            @error('id_siswa') <div class="err">{{ $message }}</div> @enderror
            @error('id_guru') <div class="err">{{ $message }}</div> @enderror
        </div>
        <button type="submit" class="btn">Proses &amp; simpan foto</button>
    </form>
</div>
<div class="card dataset-library">
    <div class="dataset-section-head">
        <h2>Sampel wajah</h2>
        <span class="muted">{{ $daftar->total() }} foto</span>
    </div>
    <div class="dataset-samples">
        @forelse ($daftar as $d)
            <figure class="dataset-sample">
                <a href="{{ route('admin.dataset.foto', $d->id_dataset) }}" target="_blank" rel="noopener" aria-label="Buka foto sampel {{ $d->id_dataset }}">
                    <img src="{{ route('admin.dataset.foto', $d->id_dataset) }}" alt="Sampel wajah {{ $folder['nama'] }}" loading="lazy">
                </a>
                <figcaption>
                    <span class="muted">{{ $d->tanggal_upload?->format('d M Y') ?? '-' }}</span>
                    <form method="POST" action="{{ route('admin.dataset.destroy', $d->id_dataset) }}" onsubmit="return confirm('Hapus foto sampel ini secara permanen?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn danger sm" type="submit">Hapus</button>
                    </form>
                </figcaption>
            </figure>
        @empty
            <div class="dataset-empty">
                <span class="dataset-folder-icon" aria-hidden="true"></span>
                <h3>Folder masih kosong</h3>
                <p class="muted">Tambahkan foto melalui form di atas.</p>
            </div>
        @endforelse
    </div>
    <div class="pager">{{ $daftar->links() }}</div>
</div>
@endsection

@push('scripts')
<script>
    (() => {
        const input = document.getElementById('dataset-files');
        const info = document.getElementById('dataset-file-info');
        input.addEventListener('change', () => {
            const n = input.files.length;
            input.setCustomValidity(n > 10 ? 'Maksimal 10 foto sekaligus.' : '');
            info.textContent = n ? n + ' foto dipilih.' : '';
        });
        input.form.addEventListener('submit', () => {
            const button = input.form.querySelector('button[type="submit"]');
            button.disabled = true;
            button.textContent = 'Memproses foto...';
        });
    })();
</script>
@endpush
