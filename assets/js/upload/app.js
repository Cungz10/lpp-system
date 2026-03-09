/**
 * app.js — Entry point Upload (upload.php)
 */

import { initFileUpload }  from './fileUpload.js';
import { deleteUpload }    from './deleteUpload.js';

function initUploadPage() {
    if (!document.getElementById('uploadForm')) return;
    initFileUpload();
    initFormSubmitState();
}

document.addEventListener('DOMContentLoaded', initUploadPage);
window.addEventListener('lpp:page-loaded', e => {
    if (e.detail?.page === 'upload') initUploadPage();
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