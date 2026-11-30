
@extends('layouts.app')

@section('title', 'Presensi Siswa')

@section('content')
<div class="topbar">
    <h1>Data Presensi</h1>
</div>

<div class="card">
    <h2>Presensi Kelas {{ $kelas?->nama_kelas ?? '-' }}</h2>
    <p class="muted">
        Wali Kelas: {{ $guru->nama }}
    </p>
    <p class="muted">
        Total catatan presensi: {{ $daftar->total() }}
    </p>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>NIS</th>
                <th>Nama Siswa</th>
                <th>Tanggal</th>
                <th>Jam Masuk</th>
                <th>Jam Pulang</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($daftar as $index => $presensi)
                <tr>
                    <td>{{ $daftar->firstItem() + $index }}</td>
                    <td>{{ $presensi->siswa?->nis ?? '-' }}</td>
                    <td>{{ $presensi->siswa?->nama ?? '-' }}</td>
                    <td>
                        {{ $presensi->tanggal?->format('d-m-Y') ?? '-' }}
                    </td>
                    <td>{{ $presensi->jam_masuk ?? '-' }}</td>
                    <td>{{ $presensi->jam_pulang ?? '-' }}</td>
                    <td>{{ $presensi->status ?? '-' }}</td>
                    <td>
                        <form method="POST"
                              action="{{ route('guru.presensi.destroy', $presensi->id_presensi) }}"
                              onsubmit="return confirm('Pindahkan catatan presensi ini ke Tempat Sampah?')">
                            @csrf
                            @method('DELETE')

                            <button class="btn danger sm" type="submit">
                                Hapus
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="muted">
                        Belum ada catatan presensi.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top:18px">
        {{ $daftar->links() }}
    </div>
</div>
@endsection
