@extends('layouts.guest')
@section('title', 'Login')
@section('content')
<h2>Masuk</h2>
<p>Presensi Wajah SMK Ar Rahmah Bantul</p>

@if (session('error')) <div class="alert error">{{ session('error') }}</div> @endif
@if (session('success')) <div class="alert success">{{ session('success') }}</div> @endif
@if ($errors->any()) <div class="alert error">{{ $errors->first() }}</div> @endif

<form method="POST" action="{{ route('login.proses') }}">
    @csrf
    <label for="username">Username</label>
    <input id="username" name="username" value="{{ old('username') }}" autocomplete="username" required autofocus>
    <label for="password">Password</label>
    <input id="password" type="password" name="password" autocomplete="current-password" required>
    <button class="btn guest-action" type="submit">Masuk</button>
</form>
<a class="btn sec guest-action" href="{{ route('presensi') }}">Presensi Wajah</a>
@endsection
