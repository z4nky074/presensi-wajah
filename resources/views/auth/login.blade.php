@extends('layouts.guest')
@section('title', 'Login')
@section('content')
<div class="login-layout">
    <section class="login-brand">
        <div class="login-school">
            <img src="{{ asset('images/logo-sekolah-ui.webp') }}" alt="Logo SMK Ar-Rahmah" width="55" height="60">
            <div><strong>SPPS</strong><small>SMK Ar-Rahmah Bantul</small></div>
        </div>
        <div class="login-identity">
            <h1>Sistem Presensi<br>Pengenalan Wajah</h1>
            <p>SMK Ar-Rahmah Bantul</p>
        </div>
        <div class="login-footer">SMK Ar-Rahmah Bantul · SPPS</div>
    </section>

    <section class="login-main">
        <div class="login-box">
            <h2>Masuk ke SPPS</h2>
            <p class="muted">Khusus admin dan guru.</p>

            @if (session('error')) <div class="alert error">{{ session('error') }}</div> @endif
            @if (session('success')) <div class="alert success">{{ session('success') }}</div> @endif
            @if ($errors->any()) <div class="alert error">{{ $errors->first() }}</div> @endif

            <form method="POST" action="{{ route('login.proses') }}">
                @csrf
                <div class="field">
                    <label for="username">Username</label>
                    <input id="username" name="username" value="{{ old('username') }}" placeholder="Masukkan username" autocomplete="username" required autofocus>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input id="password" type="password" name="password" placeholder="Masukkan password" autocomplete="current-password" required>
                </div>
                <button class="btn login-submit" type="submit">Masuk @include('partials.ui-icon', ['name' => 'arrow'])</button>
            </form>

            <div class="login-divider">Presensi tanpa login</div>
            <a class="kiosk-call" href="{{ route('presensi') }}">
                <span class="kiosk-symbol">@include('partials.ui-icon', ['name' => 'scan'])</span>
                <span><strong>Presensi Wajah</strong><small>Untuk siswa dan guru</small></span>
                @include('partials.ui-icon', ['name' => 'chev'])
            </a>
        </div>
    </section>
</div>
@endsection
