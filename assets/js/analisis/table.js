/**
 * table.js — Render tabel data + client-side sorting
 */

import { showTable } from './ui.js';

// ── Internal state ───────────────────────────────────────────────
const state = {
    originalData: [],   // data asli — tidak boleh di-mutate
    columns:      [],
    aggregation:  {},
    sortCol:      null,
    sortDir:      'asc',
};

// ── Public: render tabel ─────────────────────────────────────────

/**
 * @param {Array}  data
 * @param {Array}  selectedColumns  kolom yang dicentang user
 * @param {Object} aggregation      { type: 'detail'|'kategori' }
 */
export function renderTable(data, selectedColumns, aggregation) {
    // Simpan state untuk re-sort
    state.originalData = data;
    state.columns      = selectedColumns;
    state.aggregation  = aggregation;
    state.sortCol      = null;
    state.sortDir      = 'asc';

    _render(data, selectedColumns, aggregation);
    showTable();
}

// ── Sort by column ───────────────────────────────────────────────

export function sortByColumn(col) {
    if (state.sortCol === col) {
        state.sortDir = state.sortDir === 'asc' ? 'desc' : 'asc';
    } else {
        state.sortCol = col;
        state.sortDir = 'asc';
    }

    const isNumeric = _isNumericCol(col);

    const sorted = [...state.originalData].sort((a, b) => {
        let va = a[col] ?? (isNumeric ? 0 : '');
        let vb = b[col] ?? (isNumeric ? 0 : '');

        const result = isNumeric
            ? parseFloat(va) - parseFloat(vb)
            : String(va).localeCompare(String(vb), 'id');

        return state.sortDir === 'asc' ? result : -result;
    });

    _render(sorted, state.columns, state.aggregation);
    showTable();
}

// ── Internal render ──────────────────────────────────────────────

function _render(data, selectedColumns, aggregation) {
    const thead = document.getElementById('table-head');
    const tbody = document.getElementById('table-body');
    thead.innerHTML = '';
    tbody.innerHTML = '';

    const displayCols = _buildDisplayCols(selectedColumns, aggregation);

    // ─ Header ─
    const headerRow = document.createElement('tr');
    displayCols.forEach(col => {
        const th = document.createElement('th');
        th.style.cssText = 'cursor:pointer; user-select:none; white-space:nowrap;';

        const lbl   = document.createElement('span');
        lbl.textContent = _formatColName(col);
        th.appendChild(lbl);

        const arrow = document.createElement('span');
        arrow.style.cssText = 'margin-left:6px; font-size:10px; opacity:.5;';
        if (state.sortCol === col) {
            arrow.textContent  = state.sortDir === 'asc' ? '▲' : '▼';
            arrow.style.opacity = '1';
        } else {
            arrow.textContent = '⇅';
        }
        th.appendChild(arrow);

        th.addEventListener('click', () => sortByColumn(col));
        th.addEventListener('mouseenter', () => th.style.background = 'rgba(255,255,255,.15)');
        th.addEventListener('mouseleave', () => th.style.background = '');
        headerRow.appendChild(th);
    });
    thead.appendChild(headerRow);

    // ─ Rows ─
    data.forEach((row, idx) => {
        const tr = document.createElement('tr');
        displayCols.forEach(col => {
            const td  = document.createElement('td');
            let val   = row[col];

            if (col === 'no' && val === undefined) val = idx + 1;

            if (val === null || val === undefined) {
                td.textContent = '-';
                td.className   = 'text-muted';
            } else if (_isCurrencyCol(col)) {
                td.textContent = _fmt.currency(val);
                td.className   = 'text-number';
            } else if (_isNumericCol(col)) {
                td.textContent = _fmt.number(val);
                td.className   = 'text-number';
            } else {
                td.textContent = val;
            }
            tr.appendChild(td);
        });
        tbody.appendChild(tr);
    });
}

// ── Helpers ──────────────────────────────────────────────────────

function _buildDisplayCols(selectedColumns, aggregation) {
    let cols;
    if (aggregation.type === 'kategori') {
        cols = ['no', 'nama_kategori', ...selectedColumns];
    } else {
        cols = ['kode_cabang', 'plu', 'nama_barang', 'nama_kategori', 'satuan', 'acost', ...selectedColumns];
    }
    // Hapus duplikat, pertahankan urutan
    return [...new Set(cols)];
}

function _isNumericCol(col) {
    return col.includes('_qty') || col === 'total_sku' || col === 'no';
}

function _isCurrencyCol(col) {
    return col.includes('_value') || col === 'acost';
}

function _formatColName(col) {
    return col.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
}

const _fmt = {
    currency: (v) => {
        if (isNaN(parseFloat(v))) return 'Rp 0';
        return new Intl.NumberFormat('id-ID', {
            style: 'currency', currency: 'IDR',
            minimumFractionDigits: 0, maximumFractionDigits: 0,
        }).format(v);
    },
    number: (v) => {
        if (isNaN(parseFloat(v))) return '0';
        return new Intl.NumberFormat('id-ID').format(parseFloat(v));
    },
};
