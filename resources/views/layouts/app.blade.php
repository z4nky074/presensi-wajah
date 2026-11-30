<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') - Presensi Wajah SMK Ar Rahmah</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@php($role = session('auth_role'))
<div class="shell">
    <aside class="sidebar">
        <div class="brand">Presensi Wajah<br><small>SMK Ar Rahmah Bantul</small></div>

        @if ($role === 'admin')
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard</a>
            <a href="{{ route('admin.kelas.index') }}" class="{{ request()->routeIs('admin.kelas.*') ? 'active' : '' }}">Data Kelas</a>
            <a href="{{ route('admin.siswa.index') }}" class="{{ request()->routeIs('admin.siswa.*') ? 'active' : '' }}">Data Siswa</a>
            <a href="{{ route('admin.guru.index') }}" class="{{ request()->routeIs('admin.guru.*') ? 'active' : '' }}">Data Guru</a>
            <a href="{{ route('admin.dataset.index') }}" class="{{ request()->routeIs('admin.dataset.*') ? 'active' : '' }}">Dataset Wajah</a>
            <a href="{{ route('admin.presensi') }}" class="{{ request()->routeIs('admin.presensi') ? 'active' : '' }}">Presensi Wajah</a>
        @else
            <a href="{{ route('guru.dashboard') }}" class="{{ request()->routeIs('guru.dashboard') ? 'active' : '' }}">Dashboard</a>
        @endif

        <a href="{{ route('rekap.index') }}" class="{{ request()->routeIs('rekap.*') ? 'active' : '' }}">Rekap Presensi</a>
        <a href="{{ route('jadwal.index') }}" class="{{ request()->routeIs('jadwal.*') ? 'active' : '' }}">Jadwal Presensi</a>

        <div class="user">
            <a href="{{ route('profile.edit') }}" class="user-profile">
                <span class="profile-avatar">
                    @if (session('auth_foto_profil'))
                        <img src="{{ asset('storage/'.session('auth_foto_profil')) }}" alt="Foto profil">
                    @else
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm0 2c-4.42 0-8 2.24-8 5v1h16v-1c0-2.76-3.58-5-8-5Z"/>
                        </svg>
                    @endif
                </span>
                <span class="user-profile-text">
                    <strong>{{ session('auth_nama') }}</strong>
                    <span>{{ $role === 'admin' ? 'Admin / Staf IT' : 'Guru' }} · Edit Profil</span>
                </span>
            </a>
            <form method="POST" action="{{ route('logout') }}" style="margin-top:.6rem">
                @csrf
                <button class="btn sec sm" type="submit">Keluar</button>
            </form>
        </div>
    </aside>

    <main class="main">
        @if (session('success')) <div class="alert success">{{ session('success') }}</div> @endif
        @if (session('error')) <div class="alert error">{{ session('error') }}</div> @endif
        @yield('content')
    </main>
</div>
@stack('scripts')
</body>
</html>