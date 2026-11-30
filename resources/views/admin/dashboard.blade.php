
@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')

<div class="topbar">
    <div>
        <h1>Dashboard Admin</h1>
        <p class="muted">Selamat datang, {{ session('auth_nama') }}.</p>
    </div>
</div>

{{-- STATISTIK UTAMA --}}
<div class="grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:20px;">

    <div class="card">
        <p class="muted">Total Siswa Aktif</p>
        <h2>{{ $totalSiswa }}</h2>
    </div>

    <div class="card">
        <p class="muted">Total Guru</p>
        <h2>{{ $totalGuru }}</h2>
    </div>

    <div class="card">
        <p class="muted">Presensi Siswa Hari Ini</p>
        <h2>{{ $totalPresensi }}</h2>
    </div>

    <div class="card">
        <p class="muted">Total Kelas</p>
        <h2>{{ $totalKelas }}</h2>
    </div>

</div>

{{-- RINGKASAN PRESENSI --}}
<div class="card" style="margin-bottom:20px;">
    <h2>Ringkasan Presensi Hari Ini</h2>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:16px;margin-top:16px;">

        <div>
            <p class="muted">Hadir</p>
            <h2>{{ $totalHadir }}</h2>
        </div>

        <div>
            <p class="muted">Terlambat</p>
            <h2>{{ $totalTerlambat }}</h2>
        </div>

        <div>
            <p class="muted">Belum Presensi</p>
            <h2>{{ $belumPresensi }}</h2>
        </div>

    </div>
</div>

{{-- AKTIVITAS TERBARU --}}
<div class="card">
    <h2>Aktivitas Presensi Terbaru</h2>

    <div style="overflow-x:auto;margin-top:16px;">
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama</th>
                    <th>Peran</th>
                    <th>Kelas</th>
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
                        <td>{{ $presensi->nama }}</td>
                        <td>{{ $presensi->peran }}</td>
                        <td>{{ $presensi->nama_kelas }}</td>
                        <td>{{ $presensi->tanggal?->format('d-m-Y') ?? '-' }}</td>
                        <td>{{ $presensi->jam_masuk ?? '-' }}</td>
                        <td>{{ $presensi->jam_pulang ?? '-' }}</td>
                        <td>{{ $presensi->status }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center;">
                            Belum ada aktivitas presensi.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
