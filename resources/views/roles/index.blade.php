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

    <div class="glass table-wrap">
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
</section>
@endsection
