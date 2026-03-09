/**
 * export.js — Export data ke Excel
 * Redirect ke export.php dengan parameter yang dibutuhkan
 */

import { getFilterValues, validateFilters } from './filters.js';
import { getSelectedColumns, getAggregation } from './columns.js';
import { showError } from './ui.js';

export function exportToExcel() {
    const filters = getFilterValues();
    const errMsg  = validateFilters(filters);

    if (errMsg) {
        showError(errMsg);
        return;
    }

    const selectedColumns = getSelectedColumns();
    const aggregation     = getAggregation();

    const params = new URLSearchParams();
    params.append('cabang_ids',  JSON.stringify(filters.cabang_ids));
    params.append('periode_id',  filters.periode_id);
    params.append('columns',     JSON.stringify(selectedColumns));
    params.append('aggregation', JSON.stringify(aggregation));
    params.append('export',      'excel');

    if (filters.kategori_id)    params.append('kategori_id',    filters.kategori_id);
    if (filters.plu)            params.append('plu',            filters.plu);
    if (filters.nama_barang)    params.append('nama_barang',    filters.nama_barang);
    if (filters.bopbtk_periode) params.append('bopbtk_periode', filters.bopbtk_periode);

    // Redirect ke export.php — biarkan server yang handle download
    window.location.href = 'export.php?' + params.toString();
}
