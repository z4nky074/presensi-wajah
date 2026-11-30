
@extends('layouts.app')

@section('title', 'Dashboard Guru')

@section('content')

<div class="topbar">
    <div>
        <h1>Dashboard Guru</h1>
        <p class="muted">
            Selamat datang, {{ $guru->nama }}.
        </p>
    </div>
</div>

{{-- INFORMASI KELAS --}}
<div class="card" style="margin-bottom:20px;">
    <h2>Kelas Wali</h2>
    <p>
        Kelas: {{ $kelas?->nama_kelas ?? '-' }}
    </p>
    <p>
        Jurusan: {{ $kelas?->jurusan ?? '-' }}
        | Tingkat: {{ $kelas?->tingkat ?? '-' }}
    </p>
</div>

{{-- STATISTIK PRESENSI --}}
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;margin-bottom:20px;">

    <div class="card">
        <p class="muted">Total Siswa</p>
        <h2>{{ $totalSiswa }}</h2>
    </div>

    <div class="card">
        <p class="muted">Sudah Presensi</p>
        <h2>{{ $sudahPresensi }}</h2>
    </div>

    <div class="card">
        <p class="muted">Terlambat</p>
        <h2>{{ $terlambat }}</h2>
    </div>

    <div class="card">
        <p class="muted">Belum Presensi</p>
        <h2>{{ $belumPresensi }}</h2>
    </div>

</div>

{{-- AKTIVITAS PRESENSI TERBARU --}}
<div class="card" style="margin-bottom:20px;">
    <h2>Aktivitas Presensi Terbaru</h2>

    <div style="overflow-x:auto;margin-top:16px;">
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>NIS</th>
                    <th>Nama Siswa</th>
                    <th>Tanggal</th>
                    <th>Jam Masuk</th>
                    <th>Jam Pulang</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($presensiTerbaru as $index => $presensi)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $presensi->siswa?->nis ?? '-' }}</td>
                        <td>{{ $presensi->siswa?->nama ?? '-' }}</td>
                        <td>{{ $presensi->tanggal?->format('d-m-Y') ?? '-' }}</td>
                        <td>{{ $presensi->jam_masuk ?? '-' }}</td>
                        <td>{{ $presensi->jam_pulang ?? '-' }}</td>
                        <td>{{ $presensi->status }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center;">
                            Belum ada aktivitas presensi.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- DAFTAR SISWA --}}
<div class="card">
    <h2>Daftar Siswa</h2>
    <p class="muted">
        Total: {{ $daftar->total() }} siswa
    </p>

    <form method="GET"
          action="{{ route('guru.dashboard') }}"
          style="display:flex;gap:10px;margin-bottom:18px;flex-wrap:wrap">

        <input type="text"
               name="q"
               value="{{ request('q') }}"
               placeholder="Cari NIS atau nama siswa..."
               style="flex:1;min-width:200px">

        <button class="btn" type="submit">Cari</button>

        <a class="btn sec" href="{{ route('guru.dashboard') }}">
            Reset
        </a>
    </form>

    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>NIS</th>
                    <th>Nama Siswa</th>
                    <th>Kelas</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($daftar as $index => $siswa)
                    <tr>
                        <td>{{ $daftar->firstItem() + $index }}</td>
                        <td>{{ $siswa->nis }}</td>
                        <td>{{ $siswa->nama }}</td>
                        <td>{{ $siswa->kelas?->nama_kelas ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="muted" style="text-align:center;">
                            Belum ada data siswa.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:18px">
        {{ $daftar->links() }}
    </div>
</div>

@endsection
