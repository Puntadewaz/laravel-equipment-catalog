@extends('layouts.app')

@section('title', 'Peralatan')

@section('content')
<section
    class="page"
    data-equipment-list
    data-api-url="{{ url('/api/equipment') }}"
    data-edit-base="{{ url('/equipment') }}"
    data-can-manage="{{ $canManage ? '1' : '0' }}"
    data-can-see-code="{{ $canSeeCode ? '1' : '0' }}"
>
    <div class="page-header">
        <div>
            <p class="breadcrumb">Inventaris</p>
            <h1 class="page-title">Peralatan</h1>
            <p class="page-subtitle">Kelola dan pantau seluruh peralatan.</p>
        </div>
        @if ($canManage)
            <a href="{{ route('equipment.create') }}" class="btn btn-primary page-header__action page-header__action--desktop-only">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Tambah peralatan
            </a>
            {{-- Mobile: round floating action button in place of the header button. --}}
            <a href="{{ route('equipment.create') }}" class="fab" aria-label="Tambah peralatan" title="Tambah peralatan">
                <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            </a>
        @endif
    </div>

    {{-- Overview counts. Filled from the API meta.stats. --}}
    <section class="stats is-loading" aria-label="Ringkasan" data-stats>
        <article class="glass stat">
            <div class="stat__head">
                <span class="stat__chip stat__chip--indigo" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8 12 3 3 8l9 5 9-5Z"/><path d="M3 8v8l9 5 9-5V8"/></svg>
                </span>
                <span class="stat__label">Total</span>
            </div>
            <p class="stat__value" data-stat="total">–</p>
        </article>
        <article class="glass stat">
            <div class="stat__head">
                <span class="stat__chip stat__chip--emerald" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/></svg>
                </span>
                <span class="stat__label">Aktif</span>
            </div>
            <p class="stat__value" data-stat="active">–</p>
        </article>
        <article class="glass stat">
            <div class="stat__head">
                <span class="stat__chip stat__chip--rose" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M10 9v6M14 9v6"/></svg>
                </span>
                <span class="stat__label">Nonaktif</span>
            </div>
            <p class="stat__value" data-stat="inactive">–</p>
        </article>
        <article class="glass stat">
            <div class="stat__head">
                <span class="stat__chip stat__chip--cyan" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8Z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg>
                </span>
                <span class="stat__label">Kategori</span>
            </div>
            <p class="stat__value" data-stat="categories">–</p>
        </article>
    </section>

    {{-- Search and filters. Applied by the API (?search=&category_id=&status=), not in the browser. --}}
    <form class="glass toolbar" role="search" data-filters novalidate>
        <div class="field toolbar__search">
            <label for="equipment-search">{{ $canSeeCode ? 'Cari kode atau nama' : 'Cari nama' }}</label>
            <div class="input-wrap">
                <span class="input-icon input-icon--leading" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                </span>
                <input
                    id="equipment-search"
                    name="search"
                    type="search"
                    maxlength="100"
                    autocomplete="off"
                    placeholder="{{ $canSeeCode ? 'Contoh: EQP-001 atau bor' : 'Contoh: bor listrik' }}"
                    class="has-leading-icon"
                    data-search
                >
            </div>
        </div>

        <button type="button" class="btn btn-secondary filter-toggle" aria-expanded="false" aria-controls="filter-sheet" data-filter-toggle>
            Filter
            <span class="filter-count" data-filter-count hidden></span>
        </button>

        <div id="filter-sheet" class="filter-sheet" role="group" aria-label="Filter peralatan" data-filter-sheet>
            <div class="sheet-handle" aria-hidden="true"></div>
            <div class="sheet-head">
                <h2 class="sheet-title">Filter</h2>
                <button type="button" class="icon-btn" aria-label="Tutup filter" data-filter-close>
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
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

            <fieldset class="field segmented">
                <legend>Status</legend>
                <div class="segmented__options">
                    <label class="segmented__option">
                        <input type="radio" name="status" value="all" checked>
                        <span>Semua</span>
                    </label>
                    <label class="segmented__option">
                        <input type="radio" name="status" value="active">
                        <span>Aktif</span>
                    </label>
                    <label class="segmented__option">
                        <input type="radio" name="status" value="inactive">
                        <span>Nonaktif</span>
                    </label>
                </div>
            </fieldset>

            {{-- Mobile sheet footer. On desktop the fields above are inline and this footer is hidden. --}}
            <div class="sheet-footer">
                <button type="button" class="btn btn-ghost" data-clear-fields>Atur ulang</button>
                <button type="submit" class="btn btn-primary" data-filter-apply>Terapkan</button>
            </div>
        </div>

        <button type="button" class="btn btn-ghost desktop-reset" data-reset-filters hidden>Atur ulang</button>
    </form>

    <div class="sheet-backdrop" data-sheet-backdrop hidden></div>

    <div class="chips" data-active-filters hidden></div>

    <p class="sr-only" aria-live="polite" data-result-status></p>

    {{-- Loading: table skeleton on desktop, card skeleton on mobile --}}
    <div class="glass panel" data-state="loading" aria-busy="true">
        <p class="sr-only">Memuat data peralatan…</p>
        <div class="skeleton-table" aria-hidden="true">
            @foreach ([60, 40, 30, 20, 50, 35] as $width)
                <div class="skeleton-line" style="--w: {{ $width }}%"></div>
            @endforeach
        </div>
        <div class="skeleton-cards" aria-hidden="true">
            @foreach ([1, 2, 3, 4] as $card)
                <div class="skeleton-card"></div>
            @endforeach
        </div>
    </div>

    {{-- Error with retry --}}
    <div class="glass state-panel state-panel--error" data-state="error" hidden>
        <span class="state-panel__icon state-panel__icon--danger" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
        </span>
        <h2 class="state-panel__title">Gagal memuat data</h2>
        <p class="state-panel__desc" role="alert" data-error-message>Gagal memuat data peralatan.</p>
        <button type="button" class="btn btn-secondary" data-retry>Coba lagi</button>
    </div>

    {{-- Empty: no equipment at all --}}
    <div class="glass state-panel" data-state="empty" hidden>
        <span class="state-panel__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8 12 3 3 8l9 5 9-5Z"/><path d="M3 8v8l9 5 9-5V8"/></svg>
        </span>
        <h2 class="state-panel__title">Belum ada peralatan</h2>
        @if ($canManage)
            <p class="state-panel__desc">Tambahkan peralatan pertama untuk mulai mengelola inventaris.</p>
            <a href="{{ route('equipment.create') }}" class="btn btn-primary">Tambah peralatan pertama</a>
        @else
            <p class="state-panel__desc">Hubungi admin untuk menambahkan data.</p>
        @endif
    </div>

    {{-- Empty: data exists, but no match for the current search or filters --}}
    <div class="glass state-panel" data-state="no-results" hidden>
        <span class="state-panel__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        </span>
        <h2 class="state-panel__title" data-no-results-title>Tidak ada hasil</h2>
        <p class="state-panel__desc">Coba kata kunci lain atau atur ulang filter.</p>
        <button type="button" class="btn btn-secondary" data-reset-filters>Atur ulang filter</button>
    </div>

    {{-- Data: table on desktop, cards on mobile --}}
    <div class="stack" data-state="data" hidden>
        <div class="glass table-wrap table-wrap--desktop-only">
            <table class="data-table">
                <caption class="sr-only">Daftar peralatan</caption>
                <thead>
                    <tr>
                        @if ($canSeeCode)
                            <th scope="col">Kode</th>
                        @endif
                        <th scope="col">Nama</th>
                        <th scope="col">Kategori</th>
                        <th scope="col">Status</th>
                        @if ($canManage)
                            <th scope="col" class="cell-actions"><span class="sr-only">Aksi</span></th>
                        @endif
                    </tr>
                </thead>
                <tbody data-rows></tbody>
            </table>
        </div>

        <ul class="equipment-cards" data-cards></ul>

        <nav class="glass pagination" aria-label="Navigasi halaman" data-pagination hidden>
            <button type="button" class="btn btn-secondary" data-prev>Sebelumnya</button>
            <span class="pagination__info" data-page-info></span>
            <button type="button" class="btn btn-secondary" data-next>Berikutnya</button>
        </nav>
    </div>

    {{-- Delete confirmation (admin only) --}}
    @if ($canManage)
        <dialog class="dialog" role="alertdialog" data-delete-dialog aria-labelledby="delete-title" aria-describedby="delete-desc">
            <span class="state-panel__icon state-panel__icon--danger" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
            </span>
            <h2 id="delete-title" class="dialog-title">Hapus peralatan?</h2>
            <p id="delete-desc" class="dialog-desc">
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
