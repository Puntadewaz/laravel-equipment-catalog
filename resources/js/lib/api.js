/**
 * Thin fetch wrapper for the /api JSON endpoints.
 *
 * Success envelope: { success: true, message, data, meta }
 * Error envelope:   { success: false, message, code, errors, requestId }
 *
 * Messages shown to the user are mapped from the machine-readable `code`,
 * never parsed from the server text.
 */

export class ApiError extends Error {
    constructor(code, status, errors = {}) {
        super(code);
        this.name = 'ApiError';
        this.code = code;
        this.status = status;
        this.errors = errors;
    }
}

const MESSAGES = {
    UNAUTHENTICATED: 'Sesi Anda telah berakhir. Silakan login kembali.',
    FORBIDDEN: 'Anda tidak memiliki akses untuk aksi ini.',
    NOT_FOUND: 'Data tidak ditemukan. Mungkin sudah dihapus.',
    INTERNAL_ERROR: 'Terjadi kesalahan pada server. Coba lagi beberapa saat.',
    NETWORK: 'Tidak dapat terhubung ke server. Periksa koneksi Anda.',
};

export function messageFor(error) {
    if (!(error instanceof ApiError)) {
        return MESSAGES.NETWORK;
    }
    if (error.status === 419) {
        return 'Sesi halaman kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    }
    return MESSAGES[error.code] ?? 'Permintaan gagal. Coba lagi.';
}

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

export async function apiRequest(url, { method = 'GET', body } = {}) {
    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrfToken(),
    };
    if (body !== undefined) {
        headers['Content-Type'] = 'application/json';
    }

    let response;
    try {
        response = await fetch(url, {
            method,
            headers,
            credentials: 'same-origin',
            body: body !== undefined ? JSON.stringify(body) : undefined,
        });
    } catch {
        throw new ApiError('NETWORK', 0);
    }

    let payload = null;
    try {
        payload = await response.json();
    } catch {
        payload = null;
    }

    if (!response.ok || payload?.success !== true) {
        throw new ApiError(payload?.code ?? 'HTTP_ERROR', response.status, payload?.errors ?? {});
    }

    return payload;
}
