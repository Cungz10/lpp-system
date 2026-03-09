/**
 * app.js — Entry point Comparison (comparison.php)
 * Handles mode switching (Antar Cabang / Per Periode)
 */

function initComparisonPage() {
    if (!document.getElementById('comparisonForm')) return;
    initModeSelector();
    initFormAutoSubmit();
}

document.addEventListener('DOMContentLoaded', initComparisonPage);
window.addEventListener('lpp:page-loaded', e => {
    if (e.detail?.page === 'comparison') initComparisonPage();
});

// ── Mode selector ────────────────────────────────────────────────
function initModeSelector() {
    // Delegasi click ke semua .mode-option
    document.querySelectorAll('.mode-option').forEach(el => {
        el.addEventListener('click', () => {
            const mode = el.dataset.mode;
            if (!mode) return;
            switchMode(mode);
        });
    });
}

function switchMode(mode) {
    const modeInput = document.getElementById('mode');
    const form      = document.getElementById('comparisonForm');
    if (!modeInput || !form) return;

    modeInput.value = mode;
    form.submit();
}

// ── Auto submit select dropdowns ─────────────────────────────────
function initFormAutoSubmit() {
    const form = document.getElementById('comparisonForm');
    if (!form) return;

    // Semua select di dalam form, kecuali hidden input
    form.querySelectorAll('select').forEach(sel => {
        sel.addEventListener('change', () => form.submit());
    });
}

// Expose ke HTML data-mode attribute (buat onclick fallback)
window.switchMode = switchMode;