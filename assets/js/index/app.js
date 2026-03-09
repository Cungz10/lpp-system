/**
 * app.js — Entry point Dashboard (index.php)
 */

import { initCharts } from './charts.js';

function initDashboardPage() {
    if (!document.getElementById('cabang')) return;
    initCharts();
    initFilters();
}

document.addEventListener('DOMContentLoaded', initDashboardPage);
window.addEventListener('lpp:page-loaded', e => {
    if (e.detail?.page === 'dashboard') initDashboardPage();
});

function initFilters() {
    const cabangSel = document.getElementById('cabang');
    const periodeSel = document.getElementById('periode');
    const bopbtkSel = document.getElementById('bopbtk');

    cabangSel?.addEventListener('change', () => {
        const url = buildUrl({ cabang: cabangSel.value });
        window.location.href = url;
    });

    periodeSel?.addEventListener('change', () => {
        const url = buildUrl({
            cabang: cabangSel?.value ?? '',
            periode: periodeSel.value,
            bopbtk: bopbtkSel?.value ?? '',
        });
        window.location.href = url;
    });

    bopbtkSel?.addEventListener('change', () => {
        const url = buildUrl({
            cabang: cabangSel?.value ?? '',
            bopbtk: bopbtkSel.value,
        });
        window.location.href = url;
    });
}

function buildUrl(params = {}) {
    const qs = new URLSearchParams();
    for (const [k, v] of Object.entries(params)) {
        if (v !== '' && v !== null && v !== undefined) qs.set(k, v);
    }
    return 'dashboard.php?' + qs.toString();
}
