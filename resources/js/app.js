import { initEquipmentList } from './equipment/list.js';
import { initEquipmentForm } from './equipment/form.js';
import { initNav } from './layout/nav.js';

initNav();
initEquipmentList();
initEquipmentForm();

// Forms with data-confirm ask before submitting (used for destructive deletes).
// The server still enforces every rule; this only adds a confirmation step.
document.addEventListener('submit', (event) => {
    const message = event.target.dataset?.confirm;
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});
