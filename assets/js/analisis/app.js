/**
 * app.js — Entry point analisis page
 * Init semua module, register event listeners
 */

import { getMasterData }                                        from './api.js';
import { getInventoryData }                                     from './api.js';
import { populateCabang, populateKategori, reloadPeriode,
         getFilterValues, validateFilters, resetAllFilters }   from './filters.js';
import { initColumnPanel, toggleColumnSection,
         getSelectedColumns, getAggregation, resetColumns }    from './columns.js';
import { renderTable }                                         from './table.js';
import { exportToExcel }                                       from './export.js';
import { showLoading, hideLoading, showError,
         showNoData, resetDataView, toast }                     from './ui.js';

// ── Init ─────────────────────────────────────────────────────────

let __analisisInitDone = false;

async function initAnalisisPage() {
    if (!document.getElementById('cabang_id') || __analisisInitDone) return;
    __analisisInitDone = true;
    initColumnPanel();
    registerEvents();
    await bootstrap();
}

document.addEventListener('DOMContentLoaded', () => { initAnalisisPage(); });
window.addEventListener('lpp:page-loaded', e => {
    if (e.detail?.page === 'analisis') {
        __analisisInitDone = false;
        initAnalisisPage();
    }
});

async function bootstrap() {
    try {
        const result = await getMasterData();
        populateCabang(result.cabang   ?? []);
        populateKategori(result.kategori ?? []);
        // Periode belum dipopulate sampai user pilih cabang
    } catch (err) {
        showError('Gagal memuat data master: ' + err.message);
    }
}

// ── Event listeners ──────────────────────────────────────────────

function registerEvents() {
    // Cabang berubah → reload periode
    document.getElementById('cabang_id')
        .addEventListener('change', () => reloadPeriode());

    // BOPBTK berubah → reload periode (jika cabang sudah dipilih)
    document.getElementById('bopbtk_periode')
        .addEventListener('change', () => {
            if (document.getElementById('cabang_id').value) {
                reloadPeriode();
            }
        });

    // Tombol Load Data
    document.getElementById('btn-load')
        .addEventListener('click', () => loadData());

    // Tombol Export Excel
    document.getElementById('btn-export')
        .addEventListener('click', () => exportToExcel());

    // Toggle column panel (delegasi ke module)
    document.getElementById('column-section-title')
        ?.addEventListener('click', () => toggleColumnSection());

    // Enter di search fields → auto load
    ['plu', 'nama_barang'].forEach(id => {
        document.getElementById(id)
            ?.addEventListener('keydown', e => {
                if (e.key === 'Enter') loadData();
            });
    });
}

// ── Load Data ────────────────────────────────────────────────────

async function loadData() {
    const filters = getFilterValues();
    const errMsg  = validateFilters(filters);

    if (errMsg) {
        showError(errMsg);
        return;
    }

    const selectedColumns = getSelectedColumns();
    if (!selectedColumns.length) {
        showError('Pilih setidaknya satu kolom data');
        return;
    }

    const aggregation = getAggregation();

    showLoading();

    try {
        const payload = {
            cabang_ids:     filters.cabang_ids,
            periode_id:     filters.periode_id,
            kategori_id:    filters.kategori_id,
            plu:            filters.plu,
            nama_barang:    filters.nama_barang,
            bopbtk_periode: filters.bopbtk_periode,
            columns:        selectedColumns,
            aggregation:    aggregation,
        };

        const result = await getInventoryData(payload);

        hideLoading();

        if (result.data?.length > 0) {
            renderTable(result.data, selectedColumns, aggregation);
            toast(`${result.count} baris data berhasil dimuat`, 'success');
        } else {
            showNoData('Tidak ada data yang sesuai dengan filter.');
        }
    } catch (err) {
        hideLoading();
        showError(err.message);
    }
}

// ── Expose ke HTML onclick (untuk tombol Reset) ──────────────────
// Pakai window agar bisa dipanggil dari onclick="resetPage()"
window.resetPage = function () {
    resetAllFilters();
    resetColumns();
    resetDataView();
};
