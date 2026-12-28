<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title') - Presensi Wajah SMK Ar Rahmah</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/modern.css') }}">
</head>
<body class="guest">
    <main class="guest-shell @yield('guest-width')">
        @yield('content')
    </main>
    @stack('scripts')
</body>
</html>
