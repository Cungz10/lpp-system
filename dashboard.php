<?php
require_once __DIR__ . '/includes/config.php';
$conn = getDbConnection();

$cabang_query  = "SELECT * FROM cabang ORDER BY nama_cabang";
$cabang_result = $conn->query($cabang_query);

$selected_cabang = isset($_GET['cabang']) ? (int)$_GET['cabang'] : 0;
$selected_bopbtk = $_GET['bopbtk'] ?? '';

if ($selected_cabang == 0 && $cabang_result->num_rows > 0) {
    $first_cabang    = $cabang_result->fetch_assoc();
    $selected_cabang = $first_cabang['id'];
    $cabang_result->data_seek(0);
}

// Periode list
$periode_list_query = "SELECT * FROM periode_laporan WHERE cabang_id = ?";
if (!empty($selected_bopbtk)) $periode_list_query .= " AND bopbtk_periode = ?";
$periode_list_query .= " ORDER BY periode_start DESC";

$stmt = $conn->prepare($periode_list_query);
if (!empty($selected_bopbtk)) {
    $stmt->bind_param('is', $selected_cabang, $selected_bopbtk);
} else {
    $stmt->bind_param('i', $selected_cabang);
}
$stmt->execute();
$periode_list_result = $stmt->get_result();

$selected_periode = isset($_GET['periode']) ? (int)$_GET['periode'] : 0;
if ($selected_periode == 0 && $periode_list_result->num_rows > 0) {
    $first_periode    = $periode_list_result->fetch_assoc();
    $selected_periode = $first_periode['id'];
    $periode_list_result->data_seek(0);
}

$stmt = $conn->prepare("SELECT * FROM periode_laporan WHERE id = ? AND cabang_id = ?");
$stmt->bind_param('ii', $selected_periode, $selected_cabang);
$stmt->execute();
$periode    = $stmt->get_result()->fetch_assoc();
$periode_id = $periode['id'] ?? 0;

// Summary
$summary = null;
if ($periode_id > 0) {
    $stmt = $conn->prepare("
        SELECT
            COUNT(DISTINCT plu)            as total_sku,
            SUM(saldo_awal_value)          as total_saldo_awal,
            SUM(pengeluaran_sales_value)   as total_sales,
            SUM(intransit_value)           as total_intransit,
            SUM(koreksi_value)             as total_koreksi,
            SUM(saldo_akhir_value)         as total_saldo_akhir,
            SUM(penerimaan_supplier_value) as total_penerimaan
        FROM inventory_data WHERE periode_id = ?
    ");
    $stmt->bind_param('i', $periode_id);
    $stmt->execute();
    $summary = $stmt->get_result()->fetch_assoc();
}

// NKL breakdown
$nkl_data = null;
if ($periode_id > 0) {
    $stmt = $conn->prepare("
        SELECT
            SUM(retur_value)    as total_retur,
            SUM(rusak_value)    as total_rusak,
            SUM(lainlain_value) as total_lainlain,
            SUM(nkl_value)      as total_nkl
        FROM inventory_data WHERE periode_id = ?
    ");
    $stmt->bind_param('i', $periode_id);
    $stmt->execute();
    $nkl_data = $stmt->get_result()->fetch_assoc();
}

// Top 10 kategori
$top_kategori = [];
if ($periode_id > 0) {
    $stmt = $conn->prepare("
        SELECT k.nama_kategori,
               SUM(i.saldo_akhir_value) as total_saldo_akhir,
               SUM(i.saldo_awal_value)  as total_saldo_awal
        FROM inventory_data i
        JOIN kategori_plu k ON i.kategori_id = k.id
        WHERE i.periode_id = ?
        GROUP BY k.id, k.nama_kategori
        ORDER BY total_saldo_akhir DESC
        LIMIT 10
    ");
    $stmt->bind_param('i', $periode_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) $top_kategori[] = $row;
}

// Cabang name
$cabang_name = '';
$cabang_result->data_seek(0);
while ($row = $cabang_result->fetch_assoc()) {
    if ($row['id'] == $selected_cabang) $cabang_name = $row['nama_cabang'];
}
$cabang_result->data_seek(0);

$page_title = 'Dashboard';
if (!defined('LPP_PARTIAL')) {
    require_once __DIR__ . '/includes/header.php';
}
?>

<!-- ── JSON Data Island untuk charts.js ─────────────────────────── -->
<?php if ($summary && $nkl_data): ?>
<script id="dashboard-data" type="application/json">
<?= json_encode([
    'nkl'         => array_map('floatval', $nkl_data),
    'topKategori' => array_map(fn($k) => [
        'nama_kategori'    => $k['nama_kategori'],
        'total_saldo_akhir' => (float)$k['total_saldo_akhir'],
        'total_saldo_awal'  => (float)$k['total_saldo_awal'],
    ], $top_kategori),
], JSON_UNESCAPED_UNICODE) ?>
</script>
<?php endif; ?>

<!-- Filter Section -->
<div class="filter-bar">
    <div class="filter-bar-inner">
        <div class="filter-item">
            <label for="cabang"><i class="fa-solid fa-building"></i> Cabang</label>
            <select id="cabang">
                <?php
                $cabang_result->data_seek(0);
                while ($row = $cabang_result->fetch_assoc()):
                ?>
                    <option value="<?= $row['id'] ?>" <?= $row['id'] == $selected_cabang ? 'selected' : '' ?>>
                        <?= htmlspecialchars($row['nama_cabang']) ?> (<?= htmlspecialchars($row['kode_cabang']) ?>)
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="filter-item">
            <label for="periode"><i class="fa-regular fa-calendar"></i> Periode</label>
            <select id="periode">
                <?php
                $periode_list_result->data_seek(0);
                while ($row = $periode_list_result->fetch_assoc()):
                ?>
                    <option value="<?= $row['id'] ?>" <?= $row['id'] == $selected_periode ? 'selected' : '' ?>>
                        <?= formatTanggal($row['periode_start']) ?> - <?= formatTanggal($row['periode_end']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="filter-item">
            <label for="bopbtk"><i class="fa-solid fa-chart-column"></i> Status BOPBTK</label>
            <select id="bopbtk">
                <option value="">-- Semua Status --</option>
                <option value="Sebelum BOPBTK" <?= $selected_bopbtk == 'Sebelum BOPBTK' ? 'selected' : '' ?>>Sebelum BOPBTK</option>
                <option value="Sesudah BOPBTK" <?= $selected_bopbtk == 'Sesudah BOPBTK' ? 'selected' : '' ?>>Sesudah BOPBTK</option>
            </select>
        </div>

        <?php if ($periode): ?>
        <div class="filter-badge">
            <span class="badge-period">
                <i class="fa-solid fa-thumbtack"></i>
                <?= htmlspecialchars($cabang_name) ?> — <?= formatTanggal($periode['periode_start']) ?> s/d <?= formatTanggal($periode['periode_end']) ?>
            </span>
            <span class="badge-bopbtk" style="background: <?= strpos($periode['bopbtk_periode'], 'Sebelum') !== false ? '#3b82f6' : '#8b5cf6' ?>; color: white; padding: .4rem .8rem; border-radius: 4px; font-size: .85rem; margin-left: .5rem;">
                <?= htmlspecialchars($periode['bopbtk_periode']) ?>
            </span>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($summary): ?>
    <!-- Stats Cards -->
    <div class="dashboard-stats">
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: linear-gradient(135deg,#667eea,#764ba2);"><i class="fa-solid fa-box"></i></div>
            <div class="dash-stat-info">
                <div class="dash-stat-value"><?= number_format($summary['total_sku']) ?></div>
                <div class="dash-stat-label">Total Item</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: linear-gradient(135deg,#10b981,#059669);"><i class="fa-solid fa-sack-dollar"></i></div>
            <div class="dash-stat-info">
                <div class="dash-stat-value small"><?= formatRupiah($summary['total_saldo_awal']) ?></div>
                <div class="dash-stat-label">Saldo Awal</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: linear-gradient(135deg,#3b82f6,#1d4ed8);"><i class="fa-solid fa-cart-shopping"></i></div>
            <div class="dash-stat-info">
                <div class="dash-stat-value small"><?= formatRupiah($summary['total_sales']) ?></div>
                <div class="dash-stat-label">Total Sales</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: linear-gradient(135deg,#f59e0b,#d97706);"><i class="fa-solid fa-inbox"></i></div>
            <div class="dash-stat-info">
                <div class="dash-stat-value small"><?= formatRupiah($summary['total_penerimaan']) ?></div>
                <div class="dash-stat-label">Penerimaan</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: linear-gradient(135deg,#ef4444,#dc2626);"><i class="fa-solid fa-arrow-trend-down"></i></div>
            <div class="dash-stat-info">
                <div class="dash-stat-value small"><?= formatRupiah($nkl_data['total_nkl'] ?? 0) ?></div>
                <div class="dash-stat-label">Total NKL</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: linear-gradient(135deg,#8b5cf6,#6d28d9);"><i class="fa-solid fa-building-columns"></i></div>
            <div class="dash-stat-info">
                <div class="dash-stat-value small"><?= formatRupiah($summary['total_saldo_akhir']) ?></div>
                <div class="dash-stat-label">Saldo Akhir</div>
            </div>
        </div>
    </div>

    <!-- Charts -->
    <div class="charts-grid">
        <div class="chart-card-v2">
            <div class="chart-card-header">
                <h3><i class="fa-solid fa-chart-pie"></i> Breakdown</h3>
                <span class="chart-badge">Composition</span>
            </div>
            <div class="chart-body"><canvas id="nklChart"></canvas></div>
            <div class="chart-legend-custom">
                <div class="legend-item"><span class="legend-dot" style="background:#f87171;"></span> Retur: <?= formatRupiah($nkl_data['total_retur'] ?? 0) ?></div>
                <div class="legend-item"><span class="legend-dot" style="background:#fbbf24;"></span> Rusak: <?= formatRupiah($nkl_data['total_rusak'] ?? 0) ?></div>
                <div class="legend-item"><span class="legend-dot" style="background:#60a5fa;"></span> Lain-lain: <?= formatRupiah($nkl_data['total_lainlain'] ?? 0) ?></div>
                <div class="legend-item"><span class="legend-dot" style="background:#a78bfa;"></span> NKL: <?= formatRupiah($nkl_data['total_nkl'] ?? 0) ?></div>
            </div>
        </div>

        <div class="chart-card-v2">
            <div class="chart-card-header">
                <h3><i class="fa-solid fa-trophy"></i> Top 10 Kategori</h3>
                <span class="chart-badge">By Saldo Akhir</span>
            </div>
            <div class="chart-body"><canvas id="topKategoriChart"></canvas></div>
        </div>

        <div class="chart-card-v2 chart-wide">
            <div class="chart-card-header">
                <h3><i class="fa-solid fa-arrow-trend-up"></i> Perbandingan Saldo Awal vs Saldo Akhir</h3>
                <span class="chart-badge">Top 10 Kategori</span>
            </div>
            <div class="chart-body chart-body-wide"><canvas id="saldoComparisonChart"></canvas></div>
        </div>
    </div>

<?php else: ?>
    <div class="empty-state-v2">
        <div class="empty-icon"><i class="fa-regular fa-folder-open"></i></div>
        <h3>Tidak ada data</h3>
        <p>Pilih cabang dan periode untuk menampilkan data dashboard</p>
    </div>
<?php endif; ?>

<script type="module" src="assets/js/index/app.js"></script>

<?php if (!defined('LPP_PARTIAL')) { require_once __DIR__ . '/includes/footer.php'; } ?>
