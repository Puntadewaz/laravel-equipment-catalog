@extends('layouts.app')

@php
    $isEdit = $mode === 'edit';
    $listUrl = route('equipment.index');
    // Read-only: viewers opening the edit page. Fields stay visible but cannot change, and there is no save action.
    $readonly = (bool) $readonly;
    // Admin editing: the code is shown but locked. The server rejects any change to it.
    $lockCode = $isEdit && ! $readonly;
    $title = $readonly ? 'Lihat peralatan' : ($isEdit ? 'Ubah peralatan' : 'Tambah peralatan');
@endphp

@section('title', $title)

@section('content')
<section
    class="page page--narrow"
    data-equipment-form
    data-mode="{{ $mode }}"
    data-readonly="{{ $readonly ? '1' : '0' }}"
    data-api-url="{{ $isEdit ? url('/api/equipment/'.$equipment->id) : url('/api/equipment') }}"
    data-api-method="{{ $isEdit ? 'PUT' : 'POST' }}"
    data-list-url="{{ $listUrl }}"
>
    <div class="page-header">
        <div>
            <p class="breadcrumb"><a href="{{ $listUrl }}">Peralatan</a> / {{ $readonly ? 'Lihat' : ($isEdit ? 'Ubah' : 'Tambah') }}</p>
            @if ($readonly)
                <h1 class="page-title">Lihat peralatan</h1>
                <p class="page-subtitle">Mode baca saja. Hanya admin yang dapat mengubah data.</p>
            @else
                <h1 class="page-title">{{ $isEdit ? 'Ubah peralatan' : 'Tambah peralatan' }}</h1>
                <p class="page-subtitle">Kolom bertanda * wajib diisi.</p>
            @endif
        </div>
    </div>

    <form class="glass form-panel" novalidate data-form>
        {{-- The code is not rendered at all for viewers. --}}
        @if ($canSeeCode)
            <div class="field">
                <label for="code">Kode @unless ($readonly)<span aria-hidden="true">*</span>@endunless</label>
                <div class="input-wrap">
                    <input
                        id="code"
                        name="code"
                        type="text"
                        maxlength="50"
                        value="{{ $equipment?->code }}"
                        required
                        class="mono"
                        aria-describedby="{{ $lockCode ? 'code-hint ' : '' }}code-error"
                        @readonly($lockCode)
                        @if ($lockCode) aria-readonly="true" @endif
                    >
                    @if ($lockCode)
                        <span class="input-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                        </span>
                    @endif
                </div>
                @if ($lockCode)
                    <p id="code-hint" class="field-hint">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                        Kode tidak dapat diubah
                    </p>
                @endif
                <p id="code-error" class="field-error" data-error-for="code" hidden></p>
            </div>
        @endif

        <div class="field">
            <label for="name">Nama @unless ($readonly)<span aria-hidden="true">*</span>@endunless</label>
            <input
                id="name"
                name="name"
                type="text"
                maxlength="150"
                value="{{ $equipment?->name }}"
                required
                aria-describedby="name-error"
                @readonly($readonly)
            >
            <p id="name-error" class="field-error" data-error-for="name" hidden></p>
        </div>

        <div class="field">
            <label for="category_id">Kategori @unless ($readonly)<span aria-hidden="true">*</span>@endunless</label>
            <select id="category_id" name="category_id" required aria-describedby="category_id-error" @disabled($readonly)>
                <option value="">Pilih kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((int) $equipment?->category_id === $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
            <p id="category_id-error" class="field-error" data-error-for="category_id" hidden></p>
        </div>

        <div class="field">
            <label for="is_active">Status</label>
            <select id="is_active" name="is_active" aria-describedby="is_active-error" @disabled($readonly)>
                <option value="1" @selected($equipment?->is_active ?? true)>Aktif</option>
                <option value="0" @selected(isset($equipment) && ! $equipment->is_active)>Nonaktif</option>
            </select>
            <p id="is_active-error" class="field-error" data-error-for="is_active" hidden></p>
        </div>

        <div class="form-actions">
            @if ($readonly)
                <a href="{{ $listUrl }}" class="btn btn-secondary">Kembali ke daftar</a>
            @else
                <a href="{{ $listUrl }}" class="btn btn-ghost">Batal</a>
                <button type="submit" class="btn btn-primary" data-submit>
                    {{ $isEdit ? 'Simpan perubahan' : 'Tambah peralatan' }}
                </button>
            @endif
        </div>
    </form>
</section>
@endsection
