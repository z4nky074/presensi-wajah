
@extends('layouts.app')

@section('title', 'Jadwal Presensi')

@section('content')

@php
    $role = session('auth_role');
    $admin = $role === 'admin';
@endphp

<div class="topbar">
    <div>
        <h1>Jadwal Presensi</h1>
        <div class="muted">
            Presensi hanya diterima pada hari dengan jadwal berstatus aktif.
        </div>
    </div>

    @if ($admin)
        <a class="btn" href="{{ route('jadwal.create') }}">
            + Tambah Jadwal
        </a>
    @endif
</div>

<div class="card">
    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>Peran</th>
                    <th>Hari</th>
                    <th>Jam Masuk</th>
                    <th>Jam Pulang</th>
                    <th>Status</th>

                    @if ($admin)
                        <th>Aksi</th>
                    @endif
                </tr>
            </thead>

            <tbody>
                @forelse ($daftar as $j)
                    <tr>
                        <td>{{ ucfirst($j->peran) }}</td>
                        <td>{{ $j->hari }}</td>
                        <td>{{ substr($j->jam_masuk, 0, 5) }}</td>
                        <td>{{ substr($j->jam_pulang, 0, 5) }}</td>
                        <td>{{ ucfirst($j->status) }}</td>

                        @if ($admin)
                            <td>
                                <a class="btn sec sm"
                                   href="{{ route('jadwal.edit', $j) }}">
                                    Ubah
                                </a>

                                <form method="POST"
                                      action="{{ route('jadwal.destroy', $j) }}"
                                      style="display:inline"
                                      onsubmit="return confirm('Hapus jadwal ini?')">
                                    @csrf
                                    @method('DELETE')

                                    <button class="btn danger sm" type="submit">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $admin ? 6 : 5 }}"
                            class="muted"
                            style="text-align:center;">
                            Belum ada jadwal. Tanpa jadwal aktif,
                            presensi akan ditolak.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
