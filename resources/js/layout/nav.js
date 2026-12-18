// Mobile/tablet navigation drawer (below 64rem). On desktop the sidebar is always visible
// and this module does nothing visible. The server still enforces permissions; the drawer only shows links.
const DESKTOP_QUERY = '(min-width: 64rem)';

export function initNav() {
    const toggle = document.querySelector('[data-nav-toggle]');
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.querySelector('[data-nav-backdrop]');
    const closeButton = document.querySelector('[data-nav-close]');
    const content = document.querySelector('.app-content');

    if (!toggle || !sidebar || !backdrop || !closeButton || !content) {
        return;
    }

    const desktop = window.matchMedia(DESKTOP_QUERY);

    const isOpen = () => document.body.classList.contains('nav-open');

    function open() {
        if (desktop.matches || isOpen()) {
            return;
        }
        document.body.classList.add('nav-open');
        toggle.setAttribute('aria-expanded', 'true');
        content.inert = true;
        // Focus the first link so keyboard users start inside the drawer.
        sidebar.querySelector('a, button')?.focus();
    }

    function close({ restoreFocus = true } = {}) {
        if (!isOpen()) {
            return;
        }
        document.body.classList.remove('nav-open');
        toggle.setAttribute('aria-expanded', 'false');
        content.inert = false;
        if (restoreFocus) {
            toggle.focus();
        }
    }

    toggle.addEventListener('click', open);
    closeButton.addEventListener('click', () => close());
    backdrop.addEventListener('click', () => close());

    document.addEventListener('keydown', (event) => {
        if (!isOpen()) {
            return;
        }
        if (event.key === 'Escape') {
            close();
            return;
        }
        // Keep Tab inside the drawer while it is open.
        if (event.key === 'Tab') {
            const focusable = [...sidebar.querySelectorAll('a[href], button:not([disabled])')];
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
    });

    // Following a link navigates away, but close first so the drawer never flashes open.
    sidebar.addEventListener('click', (event) => {
        if (event.target.closest('a[href]')) {
            close({ restoreFocus: false });
        }
    });

    // Resizing to desktop must not leave the page locked behind the drawer.
    desktop.addEventListener('change', (event) => {
        if (event.matches) {
            close({ restoreFocus: false });
        }
    });
}
