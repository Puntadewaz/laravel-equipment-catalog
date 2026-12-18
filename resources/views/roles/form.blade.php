@extends('layouts.app')

@php
    use App\Enums\Ability;
    use App\Models\Role;

    $isEdit = $role !== null;
    $isAdminRole = $isEdit && $role->slug === Role::ADMIN;
    $listUrl = route('roles.index');
    $selected = old('permissions', $granted);
@endphp

@section('title', $isEdit ? 'Ubah role' : 'Tambah role')

@section('content')
<section class="page page--narrow">
    <div class="page-header">
        <div>
            <p class="breadcrumb"><a href="{{ $listUrl }}">Role</a> / {{ $isEdit ? 'Ubah' : 'Tambah' }}</p>
            <h1 class="page-title">{{ $isEdit ? 'Ubah role' : 'Tambah role' }}</h1>
            <p class="page-subtitle">
                @if ($isEdit)
                    Kode role <code>{{ $role->slug }}</code> tidak bisa diubah. Pengguna tetap terhubung ke role ini.
                @else
                    Kolom bertanda * wajib diisi. Kode role dibuat otomatis dari nama.
                @endif
            </p>
        </div>
    </div>

    <form
        class="glass form-panel"
        method="POST"
        action="{{ $isEdit ? route('roles.update', $role) : route('roles.store') }}"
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
                maxlength="50"
                value="{{ old('name', $role?->name) }}"
                required
                autofocus
                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
            >
            @error('name')
                <p id="name-error" class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <fieldset class="field permission-fieldset" @error('permissions') aria-describedby="permissions-error" @enderror>
            <legend>Hak akses</legend>
            <p class="field-hint">Centang hak yang dimiliki role ini. Daftar hak ditetapkan sistem dan tidak bisa ditambah dari sini.</p>

            @foreach ($groups as $group => $abilities)
                <div class="permission-group">
                    <p class="permission-group__title">{{ $group }}</p>
                    @foreach ($abilities as $ability)
                        @php $locked = $isAdminRole && in_array($ability, Ability::adminCore(), true); @endphp
                        <label class="check">
                            <input
                                type="checkbox"
                                name="permissions[]"
                                value="{{ $ability->value }}"
                                @checked(in_array($ability->value, $selected, true))
                                @disabled($locked)
                            >
                            <span>{{ $ability->label() }}</span>
                            <code class="check__code">{{ $ability->value }}</code>
                        </label>
                        @if ($locked)
                            {{-- Disabled checkboxes are not sent, so the locked permission is repeated here. --}}
                            <input type="hidden" name="permissions[]" value="{{ $ability->value }}">
                        @endif
                    @endforeach
                </div>
            @endforeach

            @if ($isAdminRole)
                <p class="field-hint">Hak yang dikunci wajib dimiliki role Admin sistem agar admin tidak terkunci dari aplikasi.</p>
            @endif
            @error('permissions')
                <p id="permissions-error" class="field-error" role="alert">{{ $message }}</p>
            @enderror
        </fieldset>

        <div class="form-actions">
            <a href="{{ $listUrl }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Simpan perubahan' : 'Tambah role' }}</button>
        </div>
    </form>
</section>
@endsection
