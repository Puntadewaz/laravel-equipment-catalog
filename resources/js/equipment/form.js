import { apiRequest, messageFor, ApiError } from '../lib/api.js';
import { toast } from '../lib/toast.js';

const FLASH_KEY = 'equipment-flash';
const FIELDS = ['code', 'name', 'category_id', 'is_active'];

export function initEquipmentForm() {
    const root = document.querySelector('[data-equipment-form]');
    if (!root) {
        return;
    }

    const form = root.querySelector('[data-form]');

    // Read-only (viewer): fields are disabled in the markup and there is no save button.
    // Block any native submit, e.g. from the Enter key.
    if (root.dataset.readonly === '1') {
        form.addEventListener('submit', (event) => event.preventDefault());
        return;
    }

    const submit = root.querySelector('[data-submit]');
    const apiUrl = root.dataset.apiUrl;
    const method = root.dataset.apiMethod;
    const listUrl = root.dataset.listUrl;
    const submitLabel = submit.textContent.trim();

    function fieldElements(name) {
        return {
            input: form.elements.namedItem(name),
            error: root.querySelector(`[data-error-for="${name}"]`),
        };
    }

    function clearErrors() {
        for (const name of FIELDS) {
            const { input, error } = fieldElements(name);
            error.textContent = '';
            error.hidden = true;
            input.removeAttribute('aria-invalid');
        }
    }

    function showErrors(errors) {
        let first = null;
        for (const name of FIELDS) {
            const messages = errors[name];
            if (!messages?.length) {
                continue;
            }
            const { input, error } = fieldElements(name);
            error.textContent = messages[0];
            error.hidden = false;
            input.setAttribute('aria-invalid', 'true');
            first ??= input;
        }
        first?.focus();
    }

    function payloadFromForm() {
        const data = new FormData(form);
        return {
            code: String(data.get('code') ?? '').trim(),
            name: String(data.get('name') ?? '').trim(),
            category_id: Number(data.get('category_id')) || null,
            is_active: data.get('is_active') === '1',
        };
    }

    function setBusy(busy) {
        submit.disabled = busy;
        submit.textContent = busy ? 'Menyimpan…' : submitLabel;
        form.setAttribute('aria-busy', busy ? 'true' : 'false');
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearErrors();
        setBusy(true);

        try {
            const payload = await apiRequest(apiUrl, { method, body: payloadFromForm() });
            // The list page shows this after redirect.
            sessionStorage.setItem(FLASH_KEY, payload.message);
            window.location.assign(listUrl);
        } catch (error) {
            if (error instanceof ApiError && error.code === 'VALIDATION_FAILED') {
                showErrors(error.errors);
                toast('Periksa kembali isian yang ditandai.', 'error');
            } else {
                toast(messageFor(error), 'error');
            }
            setBusy(false);
        }
    });
}
