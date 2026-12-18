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
    @php
        $user = auth()->user();
        $isAdmin = $user->role->value === 'admin';
        $initial = mb_strtoupper(mb_substr($user->name, 0, 1));
    @endphp

    <a href="#main" class="skip-link">Lewati ke konten utama</a>

    <div class="app-shell">
        {{-- Desktop: fixed sidebar. The app has one menu item, so no rail or sheet navigation is needed. --}}
        <aside class="sidebar glass glass-strong" aria-label="Navigasi utama">
            <a href="{{ route('equipment.index') }}" class="brand">
                <span class="brand__mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8 12 3 3 8l9 5 9-5Z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/></svg>
                </span>
                <span class="brand__text">
                    <span class="brand__name">Katalog Peralatan</span>
                    <span class="brand__sub">DDMS</span>
                </span>
            </a>

            <nav class="sidebar__nav" aria-label="Menu">
                <a href="{{ route('equipment.index') }}" class="nav-link" aria-current="page">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 8 12 3 3 8l9 5 9-5Z"/><path d="M3 8v8l9 5 9-5V8"/></svg>
                    <span>Peralatan</span>
                </a>
            </nav>

            <div class="sidebar__footer">
                <div class="user-card">
                    <span class="avatar" aria-hidden="true">{{ $initial }}</span>
                    <div class="user-card__meta">
                        <span class="user-card__name">{{ $user->name }}</span>
                        <span class="role-badge role-badge--{{ $isAdmin ? 'admin' : 'viewer' }}">{{ $isAdmin ? 'Admin' : 'Viewer' }}</span>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="icon-btn" aria-label="Keluar" title="Keluar">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                    </button>
                </form>
            </div>
        </aside>

        <div class="app-content">
            {{-- Mobile and tablet: sticky topbar. --}}
            <header class="topbar glass glass-strong">
                <a href="{{ route('equipment.index') }}" class="brand brand--compact">
                    <span class="brand__mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8 12 3 3 8l9 5 9-5Z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/></svg>
                    </span>
                    <span class="brand__name">Katalog Peralatan</span>
                </a>
                <div class="topbar__actions">
                    <span class="avatar" aria-hidden="true" title="{{ $user->name }} ({{ $isAdmin ? 'Admin' : 'Viewer' }})">{{ $initial }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="icon-btn" aria-label="Keluar" title="Keluar">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                        </button>
                    </form>
                </div>
            </header>

            <main id="main" class="app-main" tabindex="-1">
                @yield('content')
            </main>
        </div>
    </div>

    <div id="toast-region" class="toast-region" aria-live="polite"></div>
</body>
</html>
