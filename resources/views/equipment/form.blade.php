@extends('layouts.app')

@php
    $isEdit = $mode === 'edit';
    $listUrl = route('equipment.index');
@endphp

@section('title', $isEdit ? 'Ubah Peralatan' : 'Tambah Peralatan')

@section('content')
<section
    class="page page--narrow"
    data-equipment-form
    data-mode="{{ $mode }}"
    data-api-url="{{ $isEdit ? url('/api/equipment/'.$equipment->id) : url('/api/equipment') }}"
    data-api-method="{{ $isEdit ? 'PUT' : 'POST' }}"
    data-list-url="{{ $listUrl }}"
>
    <div class="page-header">
        <div>
            <h1 class="page-title">{{ $isEdit ? 'Ubah peralatan' : 'Tambah peralatan' }}</h1>
            <p class="page-subtitle">Kode harus unik. Kolom bertanda * wajib diisi.</p>
        </div>
    </div>

    <form class="glass panel form" novalidate data-form>
        <div class="field">
            <label for="code">Kode <span aria-hidden="true">*</span></label>
            <input
                id="code"
                name="code"
                type="text"
                maxlength="50"
                value="{{ $equipment?->code }}"
                required
                aria-describedby="code-error"
            >
            <p id="code-error" class="field-error" data-error-for="code" hidden></p>
        </div>

        <div class="field">
            <label for="name">Nama <span aria-hidden="true">*</span></label>
            <input
                id="name"
                name="name"
                type="text"
                maxlength="150"
                value="{{ $equipment?->name }}"
                required
                aria-describedby="name-error"
            >
            <p id="name-error" class="field-error" data-error-for="name" hidden></p>
        </div>

        <div class="field">
            <label for="category_id">Kategori <span aria-hidden="true">*</span></label>
            <select id="category_id" name="category_id" required aria-describedby="category_id-error">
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
            <select id="is_active" name="is_active" aria-describedby="is_active-error">
                <option value="1" @selected($equipment?->is_active ?? true)>Aktif</option>
                <option value="0" @selected(isset($equipment) && ! $equipment->is_active)>Nonaktif</option>
            </select>
            <p id="is_active-error" class="field-error" data-error-for="is_active" hidden></p>
        </div>

        <div class="form-actions">
            <a href="{{ $listUrl }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary" data-submit>
                {{ $isEdit ? 'Simpan perubahan' : 'Tambah peralatan' }}
            </button>
        </div>
    </form>
</section>
@endsection
