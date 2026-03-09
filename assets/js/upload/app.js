/**
 * app.js — Entry point Upload (upload.php)
 */

import { initFileUpload }  from './fileUpload.js';
import { deleteUpload }    from './deleteUpload.js';

document.addEventListener('DOMContentLoaded', () => {
    initFileUpload();
    initFormSubmitState();
});

// ── Disable tombol saat form submit ──────────────────────────────
function initFormSubmitState() {
    const form      = document.getElementById('uploadForm');
    const submitBtn = document.getElementById('submitBtn');
    if (!form || !submitBtn) return;

    form.addEventListener('submit', () => {
        submitBtn.disabled    = true;
        submitBtn.textContent = '⏳ Processing...';
    });
}

// ── Expose ke HTML onclick ────────────────────────────────────────
window.deleteUpload = deleteUpload;