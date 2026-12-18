@extends('layouts.app')

@php
    $isEdit = $category !== null;
    $listUrl = route('categories.index');
@endphp

@section('title', $isEdit ? 'Ubah kategori' : 'Tambah kategori')

@section('content')
<section class="page page--narrow">
    <div class="page-header">
        <div>
            <p class="breadcrumb"><a href="{{ $listUrl }}">Kategori</a> / {{ $isEdit ? 'Ubah' : 'Tambah' }}</p>
            <h1 class="page-title">{{ $isEdit ? 'Ubah kategori' : 'Tambah kategori' }}</h1>
            <p class="page-subtitle">Kolom bertanda * wajib diisi. Nama kategori harus unik.</p>
        </div>
    </div>

    <form
        class="glass form-panel"
        method="POST"
        action="{{ $isEdit ? route('categories.update', $category) : route('categories.store') }}"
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
                maxlength="100"
                value="{{ old('name', $category?->name) }}"
                required
                autofocus
                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
            >
            @error('name')
                <p id="name-error" class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-actions">
            <a href="{{ $listUrl }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Simpan perubahan' : 'Tambah kategori' }}</button>
        </div>
    </form>
</section>
@endsection
