
@extends('layouts.app')

@section('title', 'Tempat Sampah')

@section('content')
<div class="topbar">
    <h1>Tempat Sampah</h1>
</div>

<div class="card" style="margin-bottom: 1rem;">
    <h2>Tempat Sampah Guru</h2>
    <p>
        Halo, {{ $guru->nama }}.
        Berikut catatan presensi yang telah dihapus dari kelas
        <strong>{{ $kelas?->nama_kelas ?? '-' }}</strong>.
    </p>
    <p style="color: #777;">
        Data di sini hanya dapat dilihat. Pemulihan dan penghapusan
        permanen merupakan kewenangan Admin.
    </p>
</div>

<div class="card">
    <h2>Presensi Terhapus</h2>

    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>NIS</th>
                    <th>Nama Siswa</th>
                    <th>Tanggal</th>
                    <th>Jam Masuk</th>
                    <th>Jam Pulang</th>
                    <th>Dihapus Pada</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($presensiTerhapus as $index => $presensi)
                    <tr>
                        <td>{{ $presensiTerhapus->firstItem() + $index }}</td>
                        <td>{{ $presensi->siswa?->nis ?? '-' }}</td>
                        <td>{{ $presensi->siswa?->nama ?? '-' }}</td>
                        <td>{{ $presensi->tanggal?->format('d-m-Y') ?? '-' }}</td>
                        <td>{{ $presensi->jam_masuk ?? '-' }}</td>
                        <td>{{ $presensi->jam_pulang ?? '-' }}</td>
                        <td>{{ $presensi->deleted_at?->format('d-m-Y H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center;">
                            Belum ada presensi yang dihapus.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $presensiTerhapus->links() }}
</div>
@endsection
