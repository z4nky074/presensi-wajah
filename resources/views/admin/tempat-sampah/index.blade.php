
@extends('layouts.app')

@section('title', 'Tempat Sampah Admin')

@section('content')
<div class="topbar">
    <h1>Tempat Sampah</h1>
</div>

<div class="card" style="margin-bottom: 1rem;">
    <h2>Pusat Pengelolaan Data Terhapus</h2>
    <p>
        Admin dapat memeriksa, memulihkan, dan menghapus permanen
        data presensi maupun data siswa.
    </p>
</div>

@php
    $tabAktif = request('tab', 'presensi');
@endphp

<div class="card" style="margin-bottom: 1rem;">
    <div style="display:flex; gap:.75rem; flex-wrap:wrap;">
        <a href="{{ route('admin.tempat-sampah.index', ['tab' => 'presensi']) }}"
           class="btn {{ $tabAktif === 'presensi' ? '' : 'secondary' }}">
            Sampah Presensi ({{ $presensiTerhapus->total() }})
        </a>

        <a href="{{ route('admin.tempat-sampah.index', ['tab' => 'siswa']) }}"
           class="btn {{ $tabAktif === 'siswa' ? '' : 'secondary' }}">
            Sampah Siswa ({{ $siswaTerhapus->total() }})
        </a>
    </div>
</div>

@if ($tabAktif === 'presensi')
<div class="card">
    <h2>Presensi Terhapus</h2>
    <p>Total: {{ $presensiTerhapus->total() }} catatan</p>

    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>NIS</th>
                    <th>Nama Siswa</th>
                    <th>Kelas</th>
                    <th>Tanggal</th>
                    <th>Jam Masuk</th>
                    <th>Jam Pulang</th>
                    <th>Dihapus Pada</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($presensiTerhapus as $index => $presensi)
                    <tr>
                        <td>{{ $presensiTerhapus->firstItem() + $index }}</td>
                        <td>{{ $presensi->siswa?->nis ?? '-' }}</td>
                        <td>{{ $presensi->siswa?->nama ?? '-' }}</td>
                        <td>{{ $presensi->siswa?->kelas?->nama_kelas ?? '-' }}</td>
                        <td>{{ $presensi->tanggal?->format('d-m-Y') ?? '-' }}</td>
                        <td>{{ $presensi->jam_masuk ?? '-' }}</td>
                        <td>{{ $presensi->jam_pulang ?? '-' }}</td>
                        <td>{{ $presensi->deleted_at?->format('d-m-Y H:i') }}</td>
                        <td>
                            <form method="POST"
                                  action="{{ route('admin.tempat-sampah.presensi.restore', $presensi->id_presensi) }}"
                                  style="margin-bottom:.4rem">
                                @csrf
                                <button class="btn sm" type="submit">Pulihkan</button>
                            </form>

                            <form method="POST"
                                  action="{{ route('admin.tempat-sampah.presensi.force-delete', $presensi->id_presensi) }}"
                                  onsubmit="return confirm('Yakin ingin menghapus catatan presensi ini secara permanen?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn danger sm" type="submit">Hapus Permanen</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align:center;">
                            Belum ada catatan presensi yang dihapus.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:1rem;">
        {{ $presensiTerhapus->appends(['tab' => 'presensi'])->links() }}
    </div>
</div>
@endif

@if ($tabAktif === 'siswa')
<div class="card">
    <h2>Siswa Terhapus</h2>
    <p>Total: {{ $siswaTerhapus->total() }} siswa</p>

    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>NIS</th>
                    <th>Nama Siswa</th>
                    <th>Kelas</th>
                    <th>Dihapus Pada</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($siswaTerhapus as $index => $siswa)
                    <tr>
                        <td>{{ $siswaTerhapus->firstItem() + $index }}</td>
                        <td>{{ $siswa->nis }}</td>
                        <td>{{ $siswa->nama }}</td>
                        <td>{{ $siswa->kelas?->nama_kelas ?? '-' }}</td>
                        <td>{{ $siswa->deleted_at?->format('d-m-Y H:i') }}</td>
                        <td>
                            <form method="POST"
                                  action="{{ route('admin.tempat-sampah.siswa.restore', $siswa->id_siswa) }}"
                                  style="margin-bottom:.4rem">
                                @csrf
                                <button class="btn sm" type="submit">Pulihkan</button>
                            </form>

                            <form method="POST"
                                  action="{{ route('admin.tempat-sampah.siswa.force-delete', $siswa->id_siswa) }}"
                                  onsubmit="return confirm('Yakin ingin menghapus siswa ini secara permanen?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn danger sm" type="submit">Hapus Permanen</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center;">
                            Belum ada data siswa yang dihapus.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:1rem;">
        {{ $siswaTerhapus->appends(['tab' => 'siswa'])->links() }}
    </div>
</div>
@endif
@endsection
