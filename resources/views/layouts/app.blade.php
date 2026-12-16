<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Katalog Peralatan') — Katalog Peralatan</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="app-body">
    <a href="#main" class="skip-link">Lewati ke konten utama</a>

    <header class="app-header glass">
        <a href="{{ route('equipment.index') }}" class="app-brand">Katalog Peralatan</a>

        <div class="app-user">
            <span class="app-user__meta">
                {{ auth()->user()->name }}
                <span class="badge">{{ auth()->user()->role->value === 'admin' ? 'Admin' : 'Viewer' }}</span>
            </span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-ghost">Keluar</button>
            </form>
        </div>
    </header>

    <main id="main" class="app-main" tabindex="-1">
        @yield('content')
    </main>

    <div id="toast-region" class="toast-region" aria-live="polite"></div>
</body>
</html>
