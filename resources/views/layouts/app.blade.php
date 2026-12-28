<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') - Presensi Wajah SMK Ar Rahmah</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modern.css') }}">
</head>
<body>
@php($role = session('auth_role'))
@php($namaAkun = session('auth_nama') ?? ($role === 'admin' ? 'Admin' : 'Guru'))
@php($inisial = mb_strtoupper(mb_substr(trim($namaAkun), 0, 2)))
<div class="shell">
    <aside class="sidebar" id="spps-sidebar" aria-label="Navigasi utama">
        <div class="brand">
            <img src="{{ asset('images/logo-sekolah-ui.webp') }}" alt="Logo SMK Ar-Rahmah" width="45" height="49">
            <div><strong>SPPS</strong><small>SMK Ar-Rahmah Bantul</small></div>
        </div>

        <div class="sidebar-navigation">
            <div class="nav-group">Utama</div>
            @if ($role === 'admin')
                <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                    @include('partials.ui-icon', ['name' => 'dashboard']) <span>Dashboard</span>
                </a>

                <div class="nav-group">Data Master</div>
                <a href="{{ route('admin.kelas.index') }}" class="nav-link {{ request()->routeIs('admin.kelas.*') ? 'active' : '' }}" @if(request()->routeIs('admin.kelas.*')) aria-current="page" @endif>
                    @include('partials.ui-icon', ['name' => 'class']) <span>Data Kelas</span>
                </a>
                <a href="{{ route('admin.siswa.index') }}" class="nav-link {{ request()->routeIs('admin.siswa.*') ? 'active' : '' }}" @if(request()->routeIs('admin.siswa.*')) aria-current="page" @endif>
                    @include('partials.ui-icon', ['name' => 'users']) <span>Data Siswa</span>
                </a>
                <a href="{{ route('admin.guru.index') }}" class="nav-link {{ request()->routeIs('admin.guru.*') ? 'active' : '' }}" @if(request()->routeIs('admin.guru.*')) aria-current="page" @endif>
                    @include('partials.ui-icon', ['name' => 'user']) <span>Data Guru</span>
                </a>

                <div class="nav-group">Presensi</div>
                <a href="{{ route('admin.dataset.index') }}" class="nav-link {{ request()->routeIs('admin.dataset.*') ? 'active' : '' }}" @if(request()->routeIs('admin.dataset.*')) aria-current="page" @endif>
                    @include('partials.ui-icon', ['name' => 'folder']) <span>Dataset Wajah</span>
                </a>
            @else
                <a href="{{ route('guru.dashboard') }}" class="nav-link {{ request()->routeIs('guru.dashboard') ? 'active' : '' }}" @if(request()->routeIs('guru.dashboard')) aria-current="page" @endif>
                    @include('partials.ui-icon', ['name' => 'dashboard']) <span>Dashboard</span>
                </a>
                <div class="nav-group">Presensi</div>
            @endif

            <a href="{{ route('rekap.index') }}" class="nav-link {{ request()->routeIs('rekap.*') ? 'active' : '' }}" @if(request()->routeIs('rekap.*')) aria-current="page" @endif>
                @include('partials.ui-icon', ['name' => 'report']) <span>Rekap Presensi</span>
            </a>
            <a href="{{ route('jadwal.index') }}" class="nav-link {{ request()->routeIs('jadwal.*') ? 'active' : '' }}" @if(request()->routeIs('jadwal.*')) aria-current="page" @endif>
                @include('partials.ui-icon', ['name' => 'calendar']) <span>Jadwal Presensi</span>
            </a>
        </div>

        <div class="user">
            <a href="{{ route('profile.edit') }}" class="user-profile {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                <span class="profile-avatar">
                    @if (session('auth_foto_profil'))
                        <img src="{{ asset('storage/'.session('auth_foto_profil')) }}" alt="Foto profil">
                    @else
                        <span aria-hidden="true">{{ $inisial }}</span>
                    @endif
                </span>
                <span class="user-profile-text">
                    <strong>{{ $namaAkun }}</strong>
                    <span>{{ $role === 'admin' ? 'Admin / Staf IT' : 'Guru' }} · Edit Profil</span>
                </span>
                @include('partials.ui-icon', ['name' => 'chev'])
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn sec logout-btn" type="submit">
                    @include('partials.ui-icon', ['name' => 'logout']) Keluar
                </button>
            </form>
        </div>
    </aside>
    <button type="button" class="sidebar-backdrop" id="spps-nav-backdrop" aria-label="Tutup navigasi" hidden></button>

    <div class="main">
        <header class="app-header">
            <div class="app-breadcrumb">
                <button type="button" class="mobile-menu" id="spps-menu" aria-label="Buka navigasi" aria-controls="spps-sidebar" aria-expanded="false">
                    @include('partials.ui-icon', ['name' => 'menu'])
                </button>
                <span>SPPS</span>
                @include('partials.ui-icon', ['name' => 'chev'])
                <strong>@yield('title', 'Dashboard')</strong>
            </div>
            <div class="app-header-right">
                <span class="app-date">
                    @include('partials.ui-icon', ['name' => 'calendar'])
                    {{ now('Asia/Jakarta')->locale('id')->isoFormat('dddd, D MMMM YYYY') }}
                </span>
                <a href="{{ route('profile.edit') }}" class="profile-avatar header-avatar" aria-label="Edit Profil">
                    @if (session('auth_foto_profil'))
                        <img src="{{ asset('storage/'.session('auth_foto_profil')) }}" alt="">
                    @else
                        {{ $inisial }}
                    @endif
                </a>
            </div>
        </header>
        <main class="app-content">
            @if (session('success')) <div class="alert success">{{ session('success') }}</div> @endif
            @if (session('error')) <div class="alert error">{{ session('error') }}</div> @endif
            @yield('content')
        </main>
    </div>
</div>
<script>
    (() => {
        const menu = document.getElementById('spps-menu');
        const sidebar = document.getElementById('spps-sidebar');
        const backdrop = document.getElementById('spps-nav-backdrop');
        const mobile = window.matchMedia('(max-width: 720px)');

        const toggle = open => {
            sidebar.classList.toggle('mobile-open', open);
            backdrop.hidden = !open;
            menu.setAttribute('aria-expanded', String(open));
            menu.setAttribute('aria-label', open ? 'Tutup navigasi' : 'Buka navigasi');
            if (open) sidebar.querySelector('.nav-link')?.focus();
        };

        menu.addEventListener('click', () => toggle(!sidebar.classList.contains('mobile-open')));
        backdrop.addEventListener('click', () => { toggle(false); menu.focus(); });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && sidebar.classList.contains('mobile-open')) {
                toggle(false);
                menu.focus();
            }
        });
        mobile.addEventListener('change', event => { if (!event.matches) toggle(false); });
    })();
</script>
@stack('scripts')
</body>
</html>
