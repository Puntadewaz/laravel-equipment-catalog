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
        $isAdmin = $user->role === 'admin';
        $roleName = $user->roleModel?->name ?? $user->role;
        $initial = mb_strtoupper(mb_substr($user->name, 0, 1));

        // Menu items. `ability` is checked with Gate, so hidden items are also refused by the backend.
        // Icons are static SVG markup from this file, never user input.
        $navItems = [
            [
                'label' => 'Peralatan',
                'href' => route('equipment.index'),
                'active' => request()->routeIs('equipment.*'),
                'ability' => null,
                'icon' => '<path d="M21 8 12 3 3 8l9 5 9-5Z"/><path d="M3 8v8l9 5 9-5V8"/>',
            ],
            [
                'label' => 'Kategori',
                'href' => route('categories.index'),
                'active' => request()->routeIs('categories.*'),
                'ability' => null,
                'icon' => '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8Z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
            ],
            [
                'label' => 'Pengguna',
                'href' => route('users.index'),
                'active' => request()->routeIs('users.*'),
                'ability' => 'user.manage',
                'icon' => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0"/><path d="M16 3.1a4 4 0 0 1 0 7.8"/><path d="M22 21a7 7 0 0 0-4-6.3"/>',
            ],
            [
                'label' => 'Peran',
                'href' => route('roles.index'),
                'active' => request()->routeIs('roles.*'),
                'ability' => 'role.manage',
                'icon' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/>',
            ],
            [
                'label' => 'Profil',
                'href' => route('profile.edit'),
                'active' => request()->routeIs('profile.*'),
                'ability' => null,
                'icon' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
            ],
        ];
    @endphp

    <a href="#main" class="skip-link">Lewati ke konten utama</a>

    <div class="app-shell">
        {{-- Desktop: fixed sidebar. --}}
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
                @foreach ($navItems as $item)
                    @if ($item['ability'] === null || $user->can($item['ability']))
                        <a href="{{ $item['href'] }}" class="nav-link" @if ($item['active']) aria-current="page" @endif>
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $item['icon'] !!}</svg>
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endif
                @endforeach
            </nav>

            <div class="sidebar__footer">
                <div class="user-card">
                    <span class="avatar" aria-hidden="true">{{ $initial }}</span>
                    <div class="user-card__meta">
                        <span class="user-card__name">{{ $user->name }}</span>
                        <span class="role-badge role-badge--{{ $isAdmin ? 'admin' : 'viewer' }}">{{ $roleName }}</span>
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
            {{-- Mobile and tablet: sticky topbar and a horizontal menu row. --}}
            <header class="topbar glass glass-strong">
                <a href="{{ route('equipment.index') }}" class="brand brand--compact">
                    <span class="brand__mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8 12 3 3 8l9 5 9-5Z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/></svg>
                    </span>
                    <span class="brand__name">Katalog Peralatan</span>
                </a>
                <div class="topbar__actions">
                    <span class="avatar" aria-hidden="true" title="{{ $user->name }} ({{ $roleName }})">{{ $initial }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="icon-btn" aria-label="Keluar" title="Keluar">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                        </button>
                    </form>
                </div>
            </header>

            <nav class="mobile-nav" aria-label="Menu">
                @foreach ($navItems as $item)
                    @if ($item['ability'] === null || $user->can($item['ability']))
                        <a href="{{ $item['href'] }}" class="mobile-nav__link" @if ($item['active']) aria-current="page" @endif>{{ $item['label'] }}</a>
                    @endif
                @endforeach
            </nav>

            <main id="main" class="app-main" tabindex="-1">
                @if (session('status'))
                    <p class="alert alert--success" role="status">{{ session('status') }}</p>
                @endif
                @if (session('error'))
                    <p class="alert alert--danger" role="alert">{{ session('error') }}</p>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <div id="toast-region" class="toast-region" aria-live="polite"></div>
</body>
</html>
