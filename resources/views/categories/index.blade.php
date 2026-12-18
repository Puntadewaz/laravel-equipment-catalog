@extends('layouts.app')

@section('title', 'Kategori')

@section('content')
<section class="page">
    <div class="page-header">
        <div>
            <p class="breadcrumb">Inventaris</p>
            <h1 class="page-title">Kategori</h1>
            <p class="page-subtitle">Kategori dipakai untuk mengelompokkan peralatan.</p>
        </div>
        @can('category.manage')
            <a href="{{ route('categories.create') }}" class="btn btn-primary page-header__action">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Tambah kategori
            </a>
        @endcan
    </div>

    @if ($categories->isEmpty())
        <div class="glass state-panel">
            <h2 class="state-panel__title">Belum ada kategori</h2>
            @can('category.manage')
                <p class="state-panel__desc">Tambahkan kategori pertama untuk mengelompokkan peralatan.</p>
                <a href="{{ route('categories.create') }}" class="btn btn-primary">Tambah kategori pertama</a>
            @else
                <p class="state-panel__desc">Hubungi admin untuk menambahkan kategori.</p>
            @endcan
        </div>
    @else
        <div class="glass table-wrap table-wrap--desktop-only">
            <table class="data-table">
                <caption class="sr-only">Daftar kategori</caption>
                <thead>
                    <tr>
                        <th scope="col">Nama</th>
                        <th scope="col">Jumlah peralatan</th>
                        @can('category.manage')
                            <th scope="col" class="cell-actions"><span class="sr-only">Aksi</span></th>
                        @endcan
                    </tr>
                </thead>
                <tbody>
                    @foreach ($categories as $category)
                        <tr>
                            <td>{{ $category->name }}</td>
                            <td>{{ $category->equipment_count }}</td>
                            @can('category.manage')
                                <td class="cell-actions">
                                    <div class="row-actions">
                                        <a href="{{ route('categories.edit', $category) }}" class="btn btn-secondary">Ubah</a>
                                        @if ($category->equipment_count > 0)
                                            <button type="button" class="btn btn-ghost" disabled title="Dipakai {{ $category->equipment_count }} peralatan">Hapus</button>
                                        @else
                                            <form method="POST" action="{{ route('categories.destroy', $category) }}" data-confirm="Hapus kategori {{ $category->name }}? Tindakan ini tidak bisa dibatalkan.">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            @endcan
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <ul class="record-cards">
            @foreach ($categories as $category)
                <li class="glass record-card record-card--compact">
                    <div class="record-card__body">
                        <p class="record-card__title" title="{{ $category->name }}">{{ $category->name }}</p>
                        <p class="record-card__meta">{{ $category->equipment_count }} peralatan</p>
                    </div>
                    @can('category.manage')
                        <div class="record-card__actions">
                            <a href="{{ route('categories.edit', $category) }}" class="icon-btn" aria-label="Ubah {{ $category->name }}" title="Ubah">
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                            </a>
                            @if ($category->equipment_count > 0)
                                <button type="button" class="icon-btn icon-btn--danger" disabled aria-label="Hapus {{ $category->name }} (dipakai {{ $category->equipment_count }} peralatan)" title="Dipakai {{ $category->equipment_count }} peralatan">
                                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                                </button>
                            @else
                                <form method="POST" action="{{ route('categories.destroy', $category) }}" data-confirm="Hapus kategori {{ $category->name }}? Tindakan ini tidak bisa dibatalkan.">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="icon-btn icon-btn--danger" aria-label="Hapus {{ $category->name }}" title="Hapus">
                                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endcan
                </li>
            @endforeach
        </ul>
    @endif
</section>
@endsection
