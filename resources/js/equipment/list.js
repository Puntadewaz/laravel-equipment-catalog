import { apiRequest, messageFor } from '../lib/api.js';
import { toast } from '../lib/toast.js';

const FLASH_KEY = 'equipment-flash';
const SEARCH_DEBOUNCE_MS = 300;

export function initEquipmentList() {
    const root = document.querySelector('[data-equipment-list]');
    if (!root) {
        return;
    }

    const apiUrl = root.dataset.apiUrl;
    const editBase = root.dataset.editBase;
    const canManage = root.dataset.canManage === '1';

    const states = {
        loading: root.querySelector('[data-state="loading"]'),
        error: root.querySelector('[data-state="error"]'),
        empty: root.querySelector('[data-state="empty"]'),
        'no-results': root.querySelector('[data-state="no-results"]'),
        data: root.querySelector('[data-state="data"]'),
    };
    const rowsBody = root.querySelector('[data-rows]');
    const cards = root.querySelector('[data-cards]');
    const pagination = root.querySelector('[data-pagination]');
    const pageInfo = root.querySelector('[data-page-info]');
    const prevButton = root.querySelector('[data-prev]');
    const nextButton = root.querySelector('[data-next]');
    const errorMessage = root.querySelector('[data-error-message]');
    const dialog = root.querySelector('[data-delete-dialog]');
    const deleteName = root.querySelector('[data-delete-name]');

    const filterForm = root.querySelector('[data-filters]');
    const searchInput = root.querySelector('[data-search]');
    const categorySelect = root.querySelector('[data-category]');
    const statusSelect = root.querySelector('[data-status]');
    const resetButtons = root.querySelectorAll('[data-reset-filters]');
    const resultStatus = root.querySelector('[data-result-status]');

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

    function statusBadge(isActive) {
        return el('span', isActive ? 'badge badge--active' : 'badge badge--inactive', isActive ? 'Aktif' : 'Nonaktif');
    }

    function actionButtons(item) {
        const wrapper = el('div', 'row-actions');
        const edit = el('a', 'btn btn-secondary btn-sm', 'Ubah');
        edit.href = `${editBase}/${item.id}/edit`;
        edit.setAttribute('aria-label', `Ubah ${item.name}`);

        const remove = el('button', 'btn btn-danger btn-sm', 'Hapus');
        remove.type = 'button';
        remove.setAttribute('aria-label', `Hapus ${item.name}`);
        remove.addEventListener('click', () => openDelete(item));

        wrapper.append(edit, remove);
        return wrapper;
    }

    function renderRows(items) {
        rowsBody.replaceChildren();
        cards.replaceChildren();

        for (const item of items) {
            const categoryName = item.category?.name ?? '—';

            const tr = el('tr');
            tr.append(
                el('td', 'mono', item.code),
                el('td', '', item.name),
                el('td', '', categoryName),
            );
            const statusCell = el('td');
            statusCell.append(statusBadge(item.is_active));
            tr.append(statusCell);

            if (canManage) {
                const actionCell = el('td', 'cell-actions');
                actionCell.append(actionButtons(item));
                tr.append(actionCell);
            }
            rowsBody.append(tr);

            const li = el('li', 'glass equipment-card');
            const head = el('div', 'equipment-card__head');
            head.append(el('span', 'mono', item.code), statusBadge(item.is_active));
            li.append(head, el('p', 'equipment-card__name', item.name), el('p', 'equipment-card__meta', categoryName));
            if (canManage) {
                li.append(actionButtons(item));
            }
            cards.append(li);
        }
    }

    function renderPagination(meta) {
        currentPage = meta.current_page ?? 1;
        lastPage = meta.last_page ?? 1;
        const hasMultiplePages = lastPage > 1;
        pagination.hidden = !hasMultiplePages;
        pageInfo.textContent = `Halaman ${currentPage} dari ${lastPage}`;
        prevButton.disabled = currentPage <= 1;
        nextButton.disabled = currentPage >= lastPage;
    }

    // Search and filters are sent to the API; the server does the matching.
    function buildListUrl(page) {
        const params = new URLSearchParams({
            page: String(page),
            search: searchInput.value.trim(),
            category_id: categorySelect.value,
            status: statusSelect.value,
        });
        return `${apiUrl}?${params.toString()}`;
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

            if (items.length === 0 && page === 1) {
                // "No equipment at all" and "nothing matches these filters" need different messages.
                const hasAnyEquipment = (meta.total_unfiltered ?? 0) > 0;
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
            errorMessage.textContent = messageFor(error);
            showState('error');
        }
    }

    function applyFilters() {
        clearTimeout(searchTimer);
        load(1);
    }

    function scheduleSearch() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => load(1), SEARCH_DEBOUNCE_MS);
    }

    function resetFilters() {
        searchInput.value = '';
        categorySelect.value = '';
        statusSelect.value = 'all';
        applyFilters();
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
    categorySelect.addEventListener('change', applyFilters);
    statusSelect.addEventListener('change', applyFilters);
    // Enter in the search box submits the form: search now instead of waiting for the debounce.
    filterForm.addEventListener('submit', (event) => {
        event.preventDefault();
        applyFilters();
    });
    for (const button of resetButtons) {
        button.addEventListener('click', resetFilters);
    }

    // Flash message left by the form page before it redirected here.
    const flash = sessionStorage.getItem(FLASH_KEY);
    if (flash) {
        sessionStorage.removeItem(FLASH_KEY);
        toast(flash, 'success');
    }

    load(1);
}
