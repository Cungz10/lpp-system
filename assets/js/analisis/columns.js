/**
 * columns.js — Column selection panel
 * Toggle collapse, ambil selected columns, aggregation mode
 */

// ── Init ─────────────────────────────────────────────────────────

export function initColumnPanel() {
    // Start collapsed
    const content = document.getElementById('columns-content');
    const icon    = document.getElementById('collapse-icon');
    if (content && icon) {
        content.classList.add('collapsed');
        icon.textContent = '▶';
    }
}

// ── Toggle collapse ──────────────────────────────────────────────

export function toggleColumnSection() {
    const content = document.getElementById('columns-content');
    const icon    = document.getElementById('collapse-icon');
    if (!content || !icon) return;

    const isCollapsed = content.classList.toggle('collapsed');
    icon.textContent  = isCollapsed ? '▶' : '▼';
}

// ── Ambil kolom yang dicentang ───────────────────────────────────

export function getSelectedColumns() {
    return Array.from(
        document.querySelectorAll('.column-check:checked'),
        cb => cb.value
    );
}

// ── Aggregation mode dari dropdown ───────────────────────────────

export function getAggregation() {
    const type = document.getElementById('aggregation_select')?.value ?? 'detail';
    if (type === 'kategori') {
        return { type: 'kategori', groupBy: 'kategori' };
    }
    return { type: 'detail' };
}

// ── Reset ke default ─────────────────────────────────────────────

export function resetColumns() {
    // Uncheck semua dulu
    document.querySelectorAll('.column-check').forEach(cb => { cb.checked = false; });

    // Re-check default columns
    const defaults = [
        'plu', 'nama_barang', 'nama_kategori',
        'saldo_awal_qty', 'saldo_awal_value',
        'saldo_akhir_qty', 'saldo_akhir_value',
        'rusak_value', 'lainlain_value',
        'nkl_qty', 'nkl_value',
    ];
    defaults.forEach(val => {
        const cb = document.querySelector(`.column-check[value="${val}"]`);
        if (cb) cb.checked = true;
    });

    // Reset aggregation
    const aggSel = document.getElementById('aggregation_select');
    if (aggSel) aggSel.value = 'detail';
}
