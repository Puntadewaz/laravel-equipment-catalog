@extends('layouts.app')

@section('title', 'Role')

@section('content')
<section class="page">
    <div class="page-header">
        <div>
            <p class="breadcrumb">Administrasi</p>
            <h1 class="page-title">Role</h1>
            <p class="page-subtitle">Atur hak akses setiap role. Role Admin sistem selalu memiliki akses kelola pengguna dan role.</p>
        </div>
        <a href="{{ route('roles.create') }}" class="btn btn-primary page-header__action">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Tambah role
        </a>
    </div>

    <div class="glass table-wrap table-wrap--desktop-only">
        <table class="data-table">
            <caption class="sr-only">Daftar role</caption>
            <thead>
                <tr>
                    <th scope="col">Nama</th>
                    <th scope="col">Kode</th>
                    <th scope="col">Hak akses</th>
                    <th scope="col">Pengguna</th>
                    <th scope="col" class="cell-actions"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($roles as $role)
                    <tr>
                        <td>
                            {{ $role->name }}
                            @if ($role->is_system)
                                <span class="field-hint">(sistem)</span>
                            @endif
                        </td>
                        <td><code>{{ $role->slug }}</code></td>
                        <td>{{ $role->permissions_count }} dari {{ count(\App\Enums\Ability::cases()) }}</td>
                        <td>{{ $role->users_count }}</td>
                        <td class="cell-actions">
                            <div class="row-actions">
                                <a href="{{ route('roles.edit', $role) }}" class="btn btn-secondary">Ubah</a>
                                @unless ($role->is_system)
                                    <form method="POST" action="{{ route('roles.destroy', $role) }}" data-confirm="Hapus role {{ $role->name }}? Tindakan ini tidak bisa dibatalkan.">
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
        @foreach ($roles as $role)
            <li class="glass record-card record-card--compact">
                <div class="record-card__body">
                    <p class="record-card__title" title="{{ $role->name }}">{{ $role->name }}@if ($role->is_system) <span class="record-card__tag">(sistem)</span>@endif</p>
                    <p class="record-card__meta">
                        <span class="record-card__meta-item">{{ $role->permissions_count }} dari {{ count(\App\Enums\Ability::cases()) }} hak akses</span>
                        <span class="record-card__sep" aria-hidden="true">·</span>
                        <span class="record-card__meta-item">{{ $role->users_count }} pengguna</span>
                    </p>
                </div>
                <div class="record-card__actions">
                    <a href="{{ route('roles.edit', $role) }}" class="icon-btn" aria-label="Ubah {{ $role->name }}" title="Ubah">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    </a>
                    @unless ($role->is_system)
                        <form method="POST" action="{{ route('roles.destroy', $role) }}" data-confirm="Hapus role {{ $role->name }}? Tindakan ini tidak bisa dibatalkan.">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="icon-btn icon-btn--danger" aria-label="Hapus {{ $role->name }}" title="Hapus">
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                            </button>
                        </form>
                    @endunless
                </div>
            </li>
        @endforeach
    </ul>
</section>
@endsection
