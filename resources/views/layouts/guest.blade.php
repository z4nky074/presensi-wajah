<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title') - Presensi Wajah SMK Ar Rahmah</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>
        body.guest { background: var(--brand); min-height: 100vh; display: grid; place-items: center; padding: 1rem; }
        .guest-card { width: 100%; max-width: 424px; background: #fff; padding: clamp(1rem, 4vw, 2rem); border-radius: 10px; }
        .guest-card.wide { max-width: 810px; }
        .guest-card h2 { margin: 0 0 .8rem; }
        .guest-card label { margin: .8rem 0 .25rem; }
        .guest-card .guest-action { display: block; width: 100%; text-align: center; margin-top: .8rem; }
        .guest-card .guest-action.sec { border-color: var(--brand); color: var(--brand); }
        .guest-header { display: flex; flex-wrap: wrap; gap: .75rem; justify-content: space-between; align-items: center; margin-bottom: 1rem; }
    </style>
</head>
<body class="guest">
    <main class="guest-card @yield('guest-width')">
        @yield('content')
    </main>
    @stack('scripts')
</body>
</html>
