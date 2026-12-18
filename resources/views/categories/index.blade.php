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
        @can('categories.manage')
            <a href="{{ route('categories.create') }}" class="btn btn-primary page-header__action">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Tambah kategori
            </a>
        @endcan
    </div>

    @if ($categories->isEmpty())
        <div class="glass state-panel">
            <h2 class="state-panel__title">Belum ada kategori</h2>
            @can('categories.manage')
                <p class="state-panel__desc">Tambahkan kategori pertama untuk mengelompokkan peralatan.</p>
                <a href="{{ route('categories.create') }}" class="btn btn-primary">Tambah kategori pertama</a>
            @else
                <p class="state-panel__desc">Hubungi admin untuk menambahkan kategori.</p>
            @endcan
        </div>
    @else
        <div class="glass table-wrap">
            <table class="data-table">
                <caption class="sr-only">Daftar kategori</caption>
                <thead>
                    <tr>
                        <th scope="col">Nama</th>
                        <th scope="col">Jumlah peralatan</th>
                        @can('categories.manage')
                            <th scope="col" class="cell-actions"><span class="sr-only">Aksi</span></th>
                        @endcan
                    </tr>
                </thead>
                <tbody>
                    @foreach ($categories as $category)
                        <tr>
                            <td>{{ $category->name }}</td>
                            <td>{{ $category->equipment_count }}</td>
                            @can('categories.manage')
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
    @endif
</section>
@endsection
