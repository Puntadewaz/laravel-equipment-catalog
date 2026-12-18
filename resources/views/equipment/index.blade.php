@extends('layouts.app')

@section('title', 'Daftar Peralatan')

@section('content')
<section
    class="page"
    data-equipment-list
    data-api-url="{{ url('/api/equipment') }}"
    data-edit-base="{{ url('/equipment') }}"
    data-can-manage="{{ $canManage ? '1' : '0' }}"
>
    <div class="page-header">
        <div>
            <h1 class="page-title">Daftar Peralatan</h1>
            <p class="page-subtitle">Inventaris peralatan kantor.</p>
        </div>
        @if ($canManage)
            <a href="{{ route('equipment.create') }}" class="btn btn-primary">Tambah peralatan</a>
        @endif
    </div>

    {{-- Search and filters. Applied by the API (?search=&category_id=&status=), not in the browser. --}}
    <form class="glass panel filters" role="search" data-filters novalidate>
        <div class="field">
            <label for="equipment-search">Cari kode atau nama</label>
            <input
                id="equipment-search"
                name="search"
                type="search"
                maxlength="100"
                autocomplete="off"
                placeholder="Contoh: EQP-001 atau bor"
                data-search
            >
        </div>

        <div class="field">
            <label for="equipment-category">Kategori</label>
            <select id="equipment-category" name="category_id" data-category>
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label for="equipment-status">Status</label>
            <select id="equipment-status" name="status" data-status>
                <option value="all">Semua status</option>
                <option value="active">Aktif</option>
                <option value="inactive">Nonaktif</option>
            </select>
        </div>

        <button type="button" class="btn btn-ghost filters__reset" data-reset-filters>Atur ulang</button>
    </form>

    <p class="sr-only" aria-live="polite" data-result-status></p>

    {{-- Loading --}}
    <div class="glass panel" data-state="loading" aria-busy="true">
        <p class="sr-only">Memuat data peralatan…</p>
        <div class="skeleton-row" aria-hidden="true"></div>
        <div class="skeleton-row" aria-hidden="true"></div>
        <div class="skeleton-row" aria-hidden="true"></div>
    </div>

    {{-- Error with retry --}}
    <div class="glass panel" data-state="error" hidden>
        <p class="state-message" role="alert" data-error-message>Gagal memuat data peralatan.</p>
        <button type="button" class="btn btn-secondary" data-retry>Coba lagi</button>
    </div>

    {{-- Empty: no equipment at all --}}
    <div class="glass panel" data-state="empty" hidden>
        <p class="state-message">Belum ada peralatan.</p>
        @if ($canManage)
            <a href="{{ route('equipment.create') }}" class="btn btn-primary">Tambah peralatan pertama</a>
        @endif
    </div>

    {{-- Empty: data exists, but no match for the current search or filters --}}
    <div class="glass panel" data-state="no-results" hidden>
        <p class="state-message">Tidak ada peralatan yang cocok dengan pencarian atau filter ini.</p>
        <button type="button" class="btn btn-secondary" data-reset-filters>Atur ulang pencarian</button>
    </div>

    {{-- Data: table on desktop, cards on mobile --}}
    <div data-state="data" hidden>
        <div class="glass table-wrap">
            <table class="equipment-table">
                <caption class="sr-only">Daftar peralatan</caption>
                <thead>
                    <tr>
                        <th scope="col">Kode</th>
                        <th scope="col">Nama</th>
                        <th scope="col">Kategori</th>
                        <th scope="col">Status</th>
                        @if ($canManage)
                            <th scope="col"><span class="sr-only">Aksi</span></th>
                        @endif
                    </tr>
                </thead>
                <tbody data-rows></tbody>
            </table>
        </div>

        <ul class="equipment-cards" data-cards></ul>

        <nav class="pagination" aria-label="Navigasi halaman" data-pagination hidden>
            <button type="button" class="btn btn-secondary" data-prev>Sebelumnya</button>
            <span class="pagination__info" data-page-info></span>
            <button type="button" class="btn btn-secondary" data-next>Berikutnya</button>
        </nav>
    </div>

    {{-- Delete confirmation (admin only) --}}
    @if ($canManage)
        <dialog class="glass dialog" role="alertdialog" data-delete-dialog aria-labelledby="delete-title" aria-describedby="delete-desc">
            <h2 id="delete-title" class="dialog-title">Hapus peralatan?</h2>
            <p id="delete-desc">
                <span data-delete-name></span> akan dihapus dan tidak bisa dikembalikan.
            </p>
            <div class="dialog-actions">
                <button type="button" class="btn btn-secondary" data-delete-cancel>Batal</button>
                <button type="button" class="btn btn-danger" data-delete-confirm>Ya, hapus</button>
            </div>
        </dialog>
    @endif
</section>
@endsection
