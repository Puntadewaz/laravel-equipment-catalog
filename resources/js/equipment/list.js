import { apiRequest, messageFor } from '../lib/api.js';
import { toast } from '../lib/toast.js';

const FLASH_KEY = 'equipment-flash';
const SEARCH_DEBOUNCE_MS = 300;
const DESKTOP_QUERY = '(min-width: 48rem)';
const CATEGORY_TONES = 6;

// Static markup only. Server data never goes through innerHTML; it is always set with textContent.
const ICON_EDIT = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>';
const ICON_TRASH = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/></svg>';

export function initEquipmentList() {
    const root = document.querySelector('[data-equipment-list]');
    if (!root) {
        return;
    }

    const apiUrl = root.dataset.apiUrl;
    const editBase = root.dataset.editBase;
    const canManage = root.dataset.canManage === '1';
    const canSeeCode = root.dataset.canSeeCode === '1';

    const states = {
        loading: root.querySelector('[data-state="loading"]'),
        error: root.querySelector('[data-state="error"]'),
        empty: root.querySelector('[data-state="empty"]'),
        'no-results': root.querySelector('[data-state="no-results"]'),
        data: root.querySelector('[data-state="data"]'),
    };
    const noResultsTitle = root.querySelector('[data-no-results-title]');
    const rowsBody = root.querySelector('[data-rows]');
    const cards = root.querySelector('[data-cards]');
    const pagination = root.querySelector('[data-pagination]');
    const pageInfo = root.querySelector('[data-page-info]');
    const prevButton = root.querySelector('[data-prev]');
    const nextButton = root.querySelector('[data-next]');
    const errorMessage = root.querySelector('[data-error-message]');
    const dialog = root.querySelector('[data-delete-dialog]');
    const deleteName = root.querySelector('[data-delete-name]');

    const statsBox = root.querySelector('[data-stats]');
    const statElements = root.querySelectorAll('[data-stat]');

    const filterForm = root.querySelector('[data-filters]');
    const searchInput = root.querySelector('[data-search]');
    const categorySelect = root.querySelector('[data-category]');
    const statusRadios = root.querySelectorAll('input[name="status"]');
    const resetButtons = root.querySelectorAll('[data-reset-filters]');
    const desktopReset = root.querySelector('.desktop-reset');
    const resultStatus = root.querySelector('[data-result-status]');
    const chipsBox = root.querySelector('[data-active-filters]');

    const filterToggle = root.querySelector('[data-filter-toggle]');
    const filterCount = root.querySelector('[data-filter-count]');
    const sheet = root.querySelector('[data-filter-sheet]');
    const sheetBackdrop = root.querySelector('[data-sheet-backdrop]');
    const sheetClose = root.querySelector('[data-filter-close]');
    const clearSheetButton = root.querySelector('[data-clear-fields]');

    let currentPage = 1;
    let lastPage = 1;
    let pendingDelete = null;
    let searchTimer = null;
    let latestRequest = 0;

    function showState(name) {
        for (const [key, element] of Object.entries(states)) {
            element.hidden = key !== name;
        }
        states.loading.setAttribute('aria-busy', name === 'loading' ? 'true' : 'false');
    }

    // Builds DOM with textContent only, so server data is never parsed as HTML.
    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (text !== undefined) {
            node.textContent = text;
        }
        return node;
    }

    function icon(markup) {
        const template = document.createElement('template');
        template.innerHTML = markup;
        return template.content.firstElementChild;
    }

    function cell(child, className) {
        const td = el('td', className);
        td.append(child);
        return td;
    }

    function statusPill(isActive) {
        return el(
            'span',
            isActive ? 'status-pill status-pill--active' : 'status-pill status-pill--inactive',
            isActive ? 'Aktif' : 'Nonaktif',
        );
    }

    // Same name always gets the same tone, so a category keeps its color between renders.
    function categoryBadge(name) {
        let hash = 0;
        for (const char of name) {
            hash = (hash * 31 + char.codePointAt(0)) >>> 0;
        }
        return el('span', `badge-cat badge-cat--${hash % CATEGORY_TONES}`, name);
    }

    function actionButtons(item) {
        const wrapper = el('div', 'row-actions');

        const edit = el('a', 'icon-btn');
        edit.href = `${editBase}/${item.id}/edit`;
        edit.title = 'Ubah';
        edit.setAttribute('aria-label', `Ubah ${item.name}`);
        edit.append(icon(ICON_EDIT));

        const remove = el('button', 'icon-btn icon-btn--danger');
        remove.type = 'button';
        remove.title = 'Hapus';
        remove.setAttribute('aria-label', `Hapus ${item.name}`);
        remove.append(icon(ICON_TRASH));
        remove.addEventListener('click', () => openDelete(item));

        wrapper.append(edit, remove);
        return wrapper;
    }

    function card(item, categoryName) {
        const li = el('li', 'glass equipment-card');

        const head = el('div', 'equipment-card__head');
        head.append(el('p', 'equipment-card__name', item.name), statusPill(item.is_active));

        const meta = el('div', 'equipment-card__meta');
        meta.append(categoryBadge(categoryName));
        if (canSeeCode) {
            meta.append(el('span', 'code-chip', item.code));
        }

        li.append(head, meta);
        if (canManage) {
            const footer = actionButtons(item);
            footer.classList.add('equipment-card__footer');
            li.append(footer);
        }
        return li;
    }

    function renderRows(items) {
        rowsBody.replaceChildren();
        cards.replaceChildren();

        for (const item of items) {
            const categoryName = item.category?.name ?? '—';

            const tr = el('tr');
            if (canSeeCode) {
                tr.append(cell(el('span', 'code-chip', item.code)));
            }
            tr.append(cell(el('span', '', item.name)), cell(categoryBadge(categoryName)), cell(statusPill(item.is_active)));
            if (canManage) {
                tr.append(cell(actionButtons(item), 'cell-actions'));
            }
            rowsBody.append(tr);

            cards.append(card(item, categoryName));
        }
    }

    function renderPagination(meta) {
        currentPage = meta.current_page ?? 1;
        lastPage = meta.last_page ?? 1;
        pagination.hidden = lastPage <= 1;
        pageInfo.textContent = `Halaman ${currentPage} dari ${lastPage}`;
        prevButton.disabled = currentPage <= 1;
        nextButton.disabled = currentPage >= lastPage;
    }

    function renderStats(stats) {
        for (const element of statElements) {
            element.textContent = String(stats?.[element.dataset.stat] ?? '–');
        }
        statsBox.classList.remove('is-loading');
    }

    function currentFilters() {
        const status = [...statusRadios].find((radio) => radio.checked)?.value ?? 'all';
        return {
            search: searchInput.value.trim(),
            categoryId: categorySelect.value,
            status,
        };
    }

    function setStatus(value) {
        for (const radio of statusRadios) {
            radio.checked = radio.value === value;
        }
    }

    // Search and filters are sent to the API; the server does the matching.
    function buildListUrl(page) {
        const filters = currentFilters();
        const params = new URLSearchParams({
            page: String(page),
            search: filters.search,
            category_id: filters.categoryId,
            status: filters.status,
        });
        return `${apiUrl}?${params.toString()}`;
    }

    // Shows the active filters as removable chips and updates the count on the mobile Filter button.
    function renderFilterSummary() {
        const filters = currentFilters();
        const chips = [];

        if (filters.search) {
            chips.push({ label: `Cari: ${filters.search}`, clear: () => { searchInput.value = ''; } });
        }
        if (filters.categoryId) {
            const name = categorySelect.selectedOptions[0]?.textContent.trim() ?? '';
            chips.push({ label: `Kategori: ${name}`, clear: () => { categorySelect.value = ''; } });
        }
        if (filters.status !== 'all') {
            chips.push({
                label: `Status: ${filters.status === 'active' ? 'Aktif' : 'Nonaktif'}`,
                clear: () => setStatus('all'),
            });
        }

        chipsBox.replaceChildren();
        for (const chip of chips) {
            const button = el('button', 'chip', `${chip.label} ×`);
            button.type = 'button';
            button.setAttribute('aria-label', `Hapus filter ${chip.label}`);
            button.addEventListener('click', () => {
                chip.clear();
                applyFilters();
            });
            chipsBox.append(button);
        }
        chipsBox.hidden = chips.length === 0;
        desktopReset.hidden = chips.length === 0;

        // The mobile count covers the sheet filters only. Search lives outside the sheet.
        const sheetCount = (filters.categoryId ? 1 : 0) + (filters.status !== 'all' ? 1 : 0);
        filterCount.textContent = String(sheetCount);
        filterCount.hidden = sheetCount === 0;
    }

    async function load(page = 1) {
        const requestId = ++latestRequest;
        showState('loading');
        try {
            const payload = await apiRequest(buildListUrl(page));
            // A newer request (another keystroke or filter change) has started; drop this response.
            if (requestId !== latestRequest) {
                return;
            }
            const items = payload.data ?? [];
            const meta = payload.meta ?? {};
            renderStats(meta.stats);

            if (items.length === 0 && page === 1) {
                // "No equipment at all" and "nothing matches these filters" need different messages.
                const hasAnyEquipment = (meta.total_unfiltered ?? 0) > 0;
                if (hasAnyEquipment) {
                    const { search } = currentFilters();
                    noResultsTitle.textContent = search
                        ? `Tidak ada hasil untuk “${search}”`
                        : 'Tidak ada hasil untuk filter ini';
                }
                showState(hasAnyEquipment ? 'no-results' : 'empty');
                resultStatus.textContent = hasAnyEquipment ? 'Tidak ada hasil.' : 'Belum ada peralatan.';
                return;
            }

            renderRows(items);
            renderPagination(meta);
            resultStatus.textContent = `${meta.total ?? items.length} peralatan ditemukan.`;
            showState('data');
        } catch (error) {
            if (requestId !== latestRequest) {
                return;
            }
            statsBox.classList.remove('is-loading');
            errorMessage.textContent = messageFor(error);
            showState('error');
        }
    }

    function applyFilters() {
        clearTimeout(searchTimer);
        renderFilterSummary();
        load(1);
    }

    function scheduleSearch() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            renderFilterSummary();
            load(1);
        }, SEARCH_DEBOUNCE_MS);
    }

    // Desktop reset and the empty-result reset clear everything and apply at once.
    function resetAll() {
        searchInput.value = '';
        categorySelect.value = '';
        setStatus('all');
        applyFilters();
    }

    // Mobile sheet: clears only the sheet fields. "Terapkan" applies them.
    function clearSheetFields() {
        categorySelect.value = '';
        setStatus('all');
    }

    function sheetIsOpen() {
        return root.classList.contains('sheet-open');
    }

    function openSheet() {
        root.classList.add('sheet-open');
        filterToggle.setAttribute('aria-expanded', 'true');
        categorySelect.focus();
    }

    function closeSheet({ restoreFocus = true } = {}) {
        if (!sheetIsOpen()) {
            return;
        }
        root.classList.remove('sheet-open');
        filterToggle.setAttribute('aria-expanded', 'false');
        if (restoreFocus) {
            filterToggle.focus();
        }
    }

    // Keeps Tab inside the open sheet, so keyboard users cannot reach the page behind it.
    function trapFocus(event) {
        const focusable = [...sheet.querySelectorAll('button, select, input')].filter((node) => !node.disabled);
        if (focusable.length === 0) {
            return;
        }
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    }

    function openDelete(item) {
        pendingDelete = item;
        deleteName.textContent = `${item.name} (${item.code})`;
        dialog.showModal();
    }

    async function confirmDelete() {
        if (!pendingDelete) {
            return;
        }
        const item = pendingDelete;
        const confirmButton = root.querySelector('[data-delete-confirm]');
        confirmButton.disabled = true;

        try {
            const payload = await apiRequest(`${apiUrl}/${item.id}`, { method: 'DELETE' });
            dialog.close();
            toast(payload.message, 'success');
            // Reload the current page; if it became empty, step back one page.
            const targetPage = currentPage > 1 && rowsBody.children.length === 1 ? currentPage - 1 : currentPage;
            await load(targetPage);
        } catch (error) {
            dialog.close();
            toast(messageFor(error), 'error');
        } finally {
            confirmButton.disabled = false;
            pendingDelete = null;
        }
    }

    // The dialog only exists for admins; viewers never reach openDelete().
    if (dialog) {
        root.querySelector('[data-delete-cancel]').addEventListener('click', () => dialog.close());
        root.querySelector('[data-delete-confirm]').addEventListener('click', confirmDelete);
    }

    root.querySelector('[data-retry]').addEventListener('click', () => load(currentPage));
    prevButton.addEventListener('click', () => load(currentPage - 1));
    nextButton.addEventListener('click', () => load(currentPage + 1));

    searchInput.addEventListener('input', scheduleSearch);
    categorySelect.addEventListener('change', () => {
        // Changes inside the mobile sheet wait for "Terapkan".
        if (!sheetIsOpen()) {
            applyFilters();
        }
    });
    for (const radio of statusRadios) {
        radio.addEventListener('change', () => {
            if (!sheetIsOpen()) {
                applyFilters();
            }
        });
    }

    // Enter in the search box submits the form: search now instead of waiting for the debounce.
    // The sheet's "Terapkan" button also submits the form.
    filterForm.addEventListener('submit', (event) => {
        event.preventDefault();
        closeSheet();
        applyFilters();
    });

    for (const button of resetButtons) {
        button.addEventListener('click', resetAll);
    }

    if (filterToggle) {
        filterToggle.addEventListener('click', () => (sheetIsOpen() ? closeSheet() : openSheet()));
        sheetClose.addEventListener('click', () => closeSheet());
        sheetBackdrop.addEventListener('click', () => closeSheet());
        clearSheetButton.addEventListener('click', clearSheetFields);

        document.addEventListener('keydown', (event) => {
            if (!sheetIsOpen()) {
                return;
            }
            if (event.key === 'Escape') {
                event.preventDefault();
                closeSheet();
            } else if (event.key === 'Tab') {
                trapFocus(event);
            }
        });

        // If the window grows past the mobile breakpoint while the sheet is open, close it.
        window.matchMedia(DESKTOP_QUERY).addEventListener('change', (event) => {
            if (event.matches) {
                closeSheet({ restoreFocus: false });
            }
        });
    }

    // Flash message left by the form page before it redirected here.
    const flash = sessionStorage.getItem(FLASH_KEY);
    if (flash) {
        sessionStorage.removeItem(FLASH_KEY);
        toast(flash, 'success');
    }

    renderFilterSummary();
    load(1);
}
