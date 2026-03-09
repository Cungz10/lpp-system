<?php
/**
 * analisis.php — Inventory Analysis Page
 * Semua logic JS ada di assets/js/analisis/*.js (ES6 modules)
 */
$page_title = 'Inventory Analysis';
if (!defined('LPP_PARTIAL')) {
    require_once __DIR__ . '/includes/header.php';
}
?>

<link rel="stylesheet" href="assets/css/analisis_new.css">

<div class="container">

    <!-- ══ SMART FILTERING ══════════════════════════════════════════ -->
    <div class="smart-filtering">
        <div class="filter-header">
            <i class="fa-solid fa-filter"></i> Smart Filtering
        </div>

        <div class="filter-row-1">
            <div class="filter-group">
                <label>Cabang <span class="required">*</span></label>
                <select id="cabang_id" required>
                    <option value="">Pilih Cabang...</option>
                    <option value="all">⊕ Semua Cabang</option>
                </select>
            </div>

            <div class="filter-group">
                <label>Periode <span class="required">*</span></label>
                <select id="periode_id" required>
                    <option value="">Pilih Periode...</option>
                </select>
            </div>

            <div class="filter-group">
                <label>Kategori <span class="optional">(Optional)</span></label>
                <select id="kategori_id">
                    <option value="">All categories</option>
                </select>
            </div>

            <div class="filter-group">
                <label>Display Mode</label>
                <select id="aggregation_select">
                    <option value="detail">Detail (per item)</option>
                    <option value="kategori">Per Kategori</option>
                </select>
            </div>

            <div class="filter-group">
                <label>Status BOPBTK <span class="optional">(Optional)</span></label>
                <select id="bopbtk_periode">
                    <option value="">Semua Status</option>
                    <option value="Sebelum BOPBTK">Sebelum BOPBTK</option>
                    <option value="Sesudah BOPBTK">Sesudah BOPBTK</option>
                </select>
            </div>
        </div>

        <div class="filter-row-2">
            <div class="filter-group">
                <label>Search PLU</label>
                <input type="text" id="plu" placeholder="Masukkan kode PLU...">
            </div>
            <div class="filter-group">
                <label>Search Nama Barang</label>
                <input type="text" id="nama_barang" placeholder="Masukkan nama barang...">
            </div>
        </div>

        <div class="action-buttons">
            <button class="btn-primary" id="btn-load">
                <i class="fa-solid fa-play"></i> Load Data
            </button>
            <button class="btn-secondary" id="btn-export">
                <i class="fa-solid fa-file-excel"></i> Export Excel
            </button>
            <button class="btn-secondary" onclick="resetPage()" style="max-width:160px;">
                <i class="fa-solid fa-rotate-left"></i> Reset
            </button>
        </div>
    </div>

    <!-- ══ COLUMN SELECTION ═════════════════════════════════════════ -->
    <div class="right-column">
        <div class="columns-section">
            <div class="section-title" id="column-section-title">
                <span id="collapse-icon">▶</span>
                <i class="fa-solid fa-table-columns"></i> Column Selection
            </div>

            <div class="columns-content" id="columns-content">

                <div class="column-group">
                    <div class="column-group-title">Basic Info</div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_plu" class="column-check" value="plu" checked>
                        <label for="col_plu">PLU</label>
                    </div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_nama_barang" class="column-check" value="nama_barang" checked>
                        <label for="col_nama_barang">Nama Barang</label>
                    </div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_kategori" class="column-check" value="nama_kategori" checked>
                        <label for="col_kategori">Kategori</label>
                    </div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_satuan" class="column-check" value="satuan">
                        <label for="col_satuan">Satuan</label>
                    </div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_acost" class="column-check" value="acost">
                        <label for="col_acost">ACOST</label>
                    </div>
                </div>

                <div class="column-group">
                    <div class="column-group-title">Saldo</div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_saldo_awal_qty" class="column-check" value="saldo_awal_qty" checked>
                        <label for="col_saldo_awal_qty">Saldo Awal Qty</label>
                    </div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_saldo_awal_value" class="column-check" value="saldo_awal_value" checked>
                        <label for="col_saldo_awal_value">Saldo Awal Value</label>
                    </div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_saldo_akhir_qty" class="column-check" value="saldo_akhir_qty" checked>
                        <label for="col_saldo_akhir_qty">Saldo Akhir Qty</label>
                    </div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_saldo_akhir_value" class="column-check" value="saldo_akhir_value" checked>
                        <label for="col_saldo_akhir_value">Saldo Akhir Value</label>
                    </div>
                </div>

                <div class="column-group">
                    <div class="column-group-title">Penerimaan</div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_penerimaan_supplier_qty" class="column-check" value="penerimaan_supplier_qty">
                        <label for="col_penerimaan_supplier_qty">Supplier Qty</label>
                    </div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_penerimaan_supplier_value" class="column-check" value="penerimaan_supplier_value">
                        <label for="col_penerimaan_supplier_value">Supplier Value</label>
                    </div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_penerimaan_produksi_qty" class="column-check" value="penerimaan_produksi_qty">
                        <label for="col_penerimaan_produksi_qty">Produksi Qty</label>
                    </div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_penerimaan_produksi_value" class="column-check" value="penerimaan_produksi_value">
                        <label for="col_penerimaan_produksi_value">Produksi Value</label>
                    </div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_penerimaan_lainlain_qty" class="column-check" value="penerimaan_lainlain_qty">
                        <label for="col_penerimaan_lainlain_qty">Lain-lain Qty</label>
                    </div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_penerimaan_lainlain_value" class="column-check" value="penerimaan_lainlain_value">
                        <label for="col_penerimaan_lainlain_value">Lain-lain Value</label>
                    </div>
                </div>

                <div class="column-group">
                    <div class="column-group-title">Pengeluaran</div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_pengeluaran_ig_qty" class="column-check" value="pengeluaran_ig_qty">
                        <label for="col_pengeluaran_ig_qty">IG Qty</label>
                    </div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_pengeluaran_ig_value" class="column-check" value="pengeluaran_ig_value">
                        <label for="col_pengeluaran_ig_value">IG Value</label>
                    </div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_pengeluaran_fg_qty" class="column-check" value="pengeluaran_fg_qty">
                        <label for="col_pengeluaran_fg_qty">FG Qty</label>
                    </div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_pengeluaran_fg_value" class="column-check" value="pengeluaran_fg_value">
                        <label for="col_pengeluaran_fg_value">FG Value</label>
                    </div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_pengeluaran_sales_qty" class="column-check" value="pengeluaran_sales_qty">
                        <label for="col_pengeluaran_sales_qty">Sales Qty</label>
                    </div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_pengeluaran_sales_value" class="column-check" value="pengeluaran_sales_value">
                        <label for="col_pengeluaran_sales_value">Sales Value</label>
                    </div>
                </div>

                <div class="column-group">
                    <div class="column-group-title">Adjustment</div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_retur_qty" class="column-check" value="retur_qty">
                        <label for="col_retur_qty">Retur Qty</label>
                    </div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_retur_value" class="column-check" value="retur_value">
                        <label for="col_retur_value">Retur Value</label>
                    </div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_rusak_qty" class="column-check" value="rusak_qty">
                        <label for="col_rusak_qty">Rusak Qty</label>
                    </div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_rusak_value" class="column-check" value="rusak_value" checked>
                        <label for="col_rusak_value">Rusak Value</label>
                    </div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_lainlain_qty" class="column-check" value="lainlain_qty">
                        <label for="col_lainlain_qty">Lain-lain Qty</label>
                    </div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_lainlain_value" class="column-check" value="lainlain_value" checked>
                        <label for="col_lainlain_value">Lain-lain Value</label>
                    </div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_nkl_qty" class="column-check" value="nkl_qty" checked>
                        <label for="col_nkl_qty">NKL Qty</label>
                    </div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_nkl_value" class="column-check" value="nkl_value" checked>
                        <label for="col_nkl_value">NKL Value</label>
                    </div>
                </div>

                <div class="column-group">
                    <div class="column-group-title">Additional</div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_koreksi_qty" class="column-check" value="koreksi_qty">
                        <label for="col_koreksi_qty">Koreksi Qty</label>
                    </div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_koreksi_value" class="column-check" value="koreksi_value">
                        <label for="col_koreksi_value">Koreksi Value</label>
                    </div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_intransit_qty" class="column-check" value="intransit_qty">
                        <label for="col_intransit_qty">Intransit Qty</label>
                    </div>
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="col_intransit_value" class="column-check" value="intransit_value">
                        <label for="col_intransit_value">Intransit Value</label>
                    </div>
                </div>

            </div><!-- /columns-content -->
        </div><!-- /columns-section -->
    </div><!-- /right-column -->

    <!-- ══ ERROR ═════════════════════════════════════════════════════ -->
    <div id="error-container"></div>

    <!-- ══ LOADING ═══════════════════════════════════════════════════ -->
    <div class="loading" id="loading">
        <div class="spinner"></div>
        <p>Loading data...</p>
    </div>

    <!-- ══ DATA TABLE ════════════════════════════════════════════════ -->
    <div class="data-section" id="data-container" style="display:none;">
        <div class="table-wrapper">
            <table id="data-table">
                <thead id="table-head"></thead>
                <tbody id="table-body"></tbody>
            </table>
        </div>
    </div>

    <!-- ══ NO DATA ═══════════════════════════════════════════════════ -->
    <div class="no-data" id="no-data">
        Pilih filter dan klik "Load Data" untuk melihat hasil
    </div>

</div><!-- /container -->

<!-- Load JS modules — HARUS type="module" agar import/export bekerja -->
<script type="module" src="assets/js/analisis/app.js"></script>

<?php if (!defined('LPP_PARTIAL')) { require_once __DIR__ . '/includes/footer.php'; } ?>
