@extends('layouts.app')

@section('title', 'Pengguna')

@section('content')
<section class="page">
    <div class="page-header">
        <div>
            <p class="breadcrumb">Administrasi</p>
            <h1 class="page-title">Pengguna</h1>
            <p class="page-subtitle">Kelola akun, role, dan status akses. Minimal harus ada satu admin aktif.</p>
        </div>
        <a href="{{ route('users.create') }}" class="btn btn-primary page-header__action">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Tambah pengguna
        </a>
    </div>

    <div class="glass table-wrap table-wrap--desktop-only">
        <table class="data-table">
            <caption class="sr-only">Daftar pengguna</caption>
            <thead>
                <tr>
                    <th scope="col">Nama</th>
                    <th scope="col">Email</th>
                    <th scope="col">Role</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="cell-actions"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    @php $isSelf = $user->id === $currentUserId; @endphp
                    <tr>
                        <td>
                            {{ $user->name }}
                            @if ($isSelf)
                                <span class="field-hint">(Anda)</span>
                            @endif
                        </td>
                        <td>{{ $user->email }}</td>
                        <td>
                            <span class="role-badge role-badge--{{ $user->role === \App\Models\Role::ADMIN ? 'admin' : 'viewer' }}">{{ $user->roleModel?->name ?? $user->role }}</span>
                        </td>
                        <td>
                            <span class="status-pill status-pill--{{ $user->is_active ? 'active' : 'inactive' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </td>
                        <td class="cell-actions">
                            <div class="row-actions">
                                <a href="{{ route('users.edit', $user) }}" class="btn btn-secondary">Ubah</a>
                                @unless ($isSelf)
                                    <form method="POST" action="{{ route('users.destroy', $user) }}" data-confirm="Hapus pengguna {{ $user->name }}? Tindakan ini tidak bisa dibatalkan.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger">Hapus</button>
                                    </form>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <ul class="record-cards">
        @foreach ($users as $user)
            @php $isSelf = $user->id === $currentUserId; @endphp
            <li class="glass record-card record-card--compact">
                <div class="record-card__body">
                    <p class="record-card__title" title="{{ $user->name }}">{{ $user->name }}@if ($isSelf) <span class="record-card__tag">(Anda)</span>@endif</p>
                    <p class="record-card__meta">
                        <span class="record-card__meta-item" title="{{ $user->email }}">{{ $user->email }}</span>
                        <span class="record-card__sep" aria-hidden="true">·</span>
                        <span class="record-card__meta-item">{{ $user->roleModel?->name ?? $user->role }}</span>
                        <span class="record-card__sep" aria-hidden="true">·</span>
                        <span class="status-pill status-pill--sm status-pill--{{ $user->is_active ? 'active' : 'inactive' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    </p>
                </div>
                @can('user.manage')
                    <div class="record-card__actions">
                        <a href="{{ route('users.edit', $user) }}" class="icon-btn" aria-label="Ubah {{ $user->name }}" title="Ubah">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                        </a>
                        @unless ($isSelf)
                            <form method="POST" action="{{ route('users.destroy', $user) }}" data-confirm="Hapus pengguna {{ $user->name }}? Tindakan ini tidak bisa dibatalkan.">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="icon-btn icon-btn--danger" aria-label="Hapus {{ $user->name }}" title="Hapus">
                                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                                </button>
                            </form>
                        @endunless
                    </div>
                @endcan
            </li>
        @endforeach
    </ul>
</section>
@endsection
