@extends('layouts.app')

@section('title', 'Profil saya')

@section('content')
<section class="page page--narrow">
    <div class="page-header">
        <div>
            <p class="breadcrumb">Akun</p>
            <h1 class="page-title">Profil saya</h1>
            <p class="page-subtitle">Ubah nama, email, dan password Anda.</p>
        </div>
    </div>

    <form class="glass form-panel" method="POST" action="{{ route('profile.update') }}" novalidate>
        @csrf
        @method('PUT')
        <h2 class="sheet-title">Informasi akun</h2>

        <div class="field">
            <label for="name">Nama <span aria-hidden="true">*</span></label>
            <input
                id="name"
                name="name"
                type="text"
                maxlength="255"
                value="{{ old('name', $user->name) }}"
                required
                autocomplete="name"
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
                value="{{ old('email', $user->email) }}"
                required
                autocomplete="email"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
            >
            @error('email')
                <p id="email-error" class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Simpan profil</button>
        </div>
    </form>

    <form class="glass form-panel" method="POST" action="{{ route('profile.password') }}" novalidate>
        @csrf
        @method('PUT')
        <h2 class="sheet-title">Ganti password</h2>
        <p class="field-hint">Password minimal 8 karakter dan harus berbeda dari password lama.</p>

        <div class="field">
            <label for="current_password">Password lama <span aria-hidden="true">*</span></label>
            <input
                id="current_password"
                name="current_password"
                type="password"
                required
                autocomplete="current-password"
                @error('current_password') aria-invalid="true" aria-describedby="current_password-error" @enderror
            >
            @error('current_password')
                <p id="current_password-error" class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="password">Password baru <span aria-hidden="true">*</span></label>
            <input
                id="password"
                name="password"
                type="password"
                required
                autocomplete="new-password"
                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
            >
            @error('password')
                <p id="password-error" class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="field">
            <label for="password_confirmation">Konfirmasi password baru <span aria-hidden="true">*</span></label>
            <input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                required
                autocomplete="new-password"
            >
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Ganti password</button>
        </div>
    </form>
</section>
@endsection
