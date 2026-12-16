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

    {{-- Empty --}}
    <div class="glass panel" data-state="empty" hidden>
        <p class="state-message">Belum ada peralatan.</p>
        @if ($canManage)
            <a href="{{ route('equipment.create') }}" class="btn btn-primary">Tambah peralatan pertama</a>
        @endif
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
