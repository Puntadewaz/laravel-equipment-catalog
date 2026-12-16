const DURATION_MS = 4000;

/**
 * Shows a short-lived notification. Success uses role="status" and errors use
 * role="alert" so screen readers announce them without moving focus.
 */
export function toast(message, variant = 'success') {
    const region = document.getElementById('toast-region');
    if (!region) {
        return;
    }

    const item = document.createElement('div');
    item.className = `toast toast--${variant} glass`;
    item.setAttribute('role', variant === 'error' ? 'alert' : 'status');
    item.textContent = message;
    region.appendChild(item);

    window.setTimeout(() => item.remove(), DURATION_MS);
}
