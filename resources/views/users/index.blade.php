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
            <li class="glass record-card">
                <dl class="record-card__fields">
                    <div class="record-card__field">
                        <dt>Nama</dt>
                        <dd>
                            {{ $user->name }}
                            @if ($isSelf)
                                <span class="field-hint">(Anda)</span>
                            @endif
                        </dd>
                    </div>
                    <div class="record-card__field">
                        <dt>Email</dt>
                        <dd>{{ $user->email }}</dd>
                    </div>
                    <div class="record-card__field">
                        <dt>Role</dt>
                        <dd>
                            <span class="role-badge role-badge--{{ $user->role === \App\Models\Role::ADMIN ? 'admin' : 'viewer' }}">{{ $user->roleModel?->name ?? $user->role }}</span>
                        </dd>
                    </div>
                    <div class="record-card__field">
                        <dt>Status</dt>
                        <dd>
                            <span class="status-pill status-pill--{{ $user->is_active ? 'active' : 'inactive' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </dd>
                    </div>
                </dl>
                <div class="record-card__footer">
                    <a href="{{ route('users.edit', $user) }}" class="btn btn-secondary">Ubah</a>
                    @unless ($isSelf)
                        <form method="POST" action="{{ route('users.destroy', $user) }}" data-confirm="Hapus pengguna {{ $user->name }}? Tindakan ini tidak bisa dibatalkan.">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">Hapus</button>
                        </form>
                    @endunless
                </div>
            </li>
        @endforeach
    </ul>
</section>
@endsection
