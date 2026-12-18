@extends('layouts.app')

@php
    use App\Enums\UserRole;

    $isEdit = $user !== null;
    $isSelf = $isEdit && $user->id === auth()->id();
    $listUrl = route('users.index');
    $currentRole = $isEdit ? $user->role->value : UserRole::Viewer->value;
    $currentActive = $isEdit ? ($user->is_active ? '1' : '0') : '1';
@endphp

@section('title', $isEdit ? 'Ubah pengguna' : 'Tambah pengguna')

@section('content')
<section class="page page--narrow">
    <div class="page-header">
        <div>
            <p class="breadcrumb"><a href="{{ $listUrl }}">Pengguna</a> / {{ $isEdit ? 'Ubah' : 'Tambah' }}</p>
            <h1 class="page-title">{{ $isEdit ? 'Ubah pengguna' : 'Tambah pengguna' }}</h1>
            <p class="page-subtitle">
                @if ($isSelf)
                    Ini akun Anda sendiri. Role dan status tidak bisa diubah dari sini.
                @else
                    Kolom bertanda * wajib diisi.
                @endif
            </p>
        </div>
    </div>

    <form
        class="glass form-panel"
        method="POST"
        action="{{ $isEdit ? route('users.update', $user) : route('users.store') }}"
        novalidate
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="field">
            <label for="name">Nama <span aria-hidden="true">*</span></label>
            <input
                id="name"
                name="name"
                type="text"
                maxlength="255"
                value="{{ old('name', $user?->name) }}"
                required
                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
            >
            @error('name')
                <p id="name-error" class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="email">Email <span aria-hidden="true">*</span></label>
            <input
                id="email"
                name="email"
                type="email"
                maxlength="255"
                value="{{ old('email', $user?->email) }}"
                required
                autocomplete="off"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
            >
            @error('email')
                <p id="email-error" class="field-error">{{ $message }}</p>
            @enderror
        </div>

        @if ($isSelf)
            {{-- Own account: keep the current values so the update is a no-op for role and status. --}}
            <input type="hidden" name="role" value="{{ $currentRole }}">
            <input type="hidden" name="is_active" value="{{ $currentActive }}">
            <div class="field">
                <span class="field-label">Role</span>
                <p>{{ $currentRole === UserRole::Admin->value ? 'Admin' : 'Viewer' }}</p>
            </div>
            <div class="field">
                <span class="field-label">Status</span>
                <p>{{ $currentActive === '1' ? 'Aktif' : 'Nonaktif' }}</p>
            </div>
        @else
            <div class="field">
                <label for="role">Role <span aria-hidden="true">*</span></label>
                <select id="role" name="role" required @error('role') aria-invalid="true" aria-describedby="role-error" @enderror>
                    <option value="{{ UserRole::Admin->value }}" @selected(old('role', $currentRole) === UserRole::Admin->value)>Admin</option>
                    <option value="{{ UserRole::Viewer->value }}" @selected(old('role', $currentRole) === UserRole::Viewer->value)>Viewer</option>
                </select>
                @error('role')
                    <p id="role-error" class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label for="is_active">Status <span aria-hidden="true">*</span></label>
                <select id="is_active" name="is_active" required @error('is_active') aria-invalid="true" aria-describedby="is_active-error" @enderror>
                    <option value="1" @selected(old('is_active', $currentActive) === '1')>Aktif</option>
                    <option value="0" @selected(old('is_active', $currentActive) === '0')>Nonaktif</option>
                </select>
                @error('is_active')
                    <p id="is_active-error" class="field-error">{{ $message }}</p>
                @enderror
            </div>
        @endif

        @error('user')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror

        @unless ($isEdit)
            <div class="field">
                <label for="password">Password awal <span aria-hidden="true">*</span></label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="new-password"
                    @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                >
                <p class="field-hint">Minimal 8 karakter. Berikan password ini kepada pengguna.</p>
                @error('password')
                    <p id="password-error" class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label for="password_confirmation">Konfirmasi password <span aria-hidden="true">*</span></label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
            </div>
        @endunless

        <div class="form-actions">
            <a href="{{ $listUrl }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Simpan perubahan' : 'Tambah pengguna' }}</button>
        </div>
    </form>
</section>
@endsection
