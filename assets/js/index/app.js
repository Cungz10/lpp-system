/**
 * app.js — Entry point Dashboard (index.php)
 * - Inisialisasi charts
 * - Filter navigation (cabang / periode / bopbtk) tanpa inline onchange
 */

import { initCharts } from './charts.js';

document.addEventListener('DOMContentLoaded', () => {
    initCharts();
    initFilters();
});

// ── Filter navigation ─────────────────────────────────────────────
function initFilters() {
    const cabangSel  = document.getElementById('cabang');
    const periodeSel = document.getElementById('periode');
    const bopbtkSel  = document.getElementById('bopbtk');

    // Cabang berubah → reload tanpa periode & bopbtk (biar default)
    cabangSel?.addEventListener('change', () => {
        const url = buildUrl({ cabang: cabangSel.value });
        window.location.href = url;
    });

    // Periode berubah → pertahankan cabang + bopbtk
    periodeSel?.addEventListener('change', () => {
        const url = buildUrl({
            cabang:  cabangSel?.value  ?? '',
            periode: periodeSel.value,
            bopbtk:  bopbtkSel?.value  ?? '',
        });
        window.location.href = url;
    });

    // BOPBTK berubah → pertahankan cabang, reset periode
    bopbtkSel?.addEventListener('change', () => {
        const url = buildUrl({
            cabang: cabangSel?.value ?? '',
            bopbtk: bopbtkSel.value,
        });
        window.location.href = url;
    });
}

// ── URL builder ──────────────────────────────────────────────────
function buildUrl(params = {}) {
    const qs = new URLSearchParams();
    for (const [k, v] of Object.entries(params)) {
        if (v !== '' && v !== null && v !== undefined) qs.set(k, v);
    }
    return '?' + qs.toString();
}