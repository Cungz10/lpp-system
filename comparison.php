<?php
require_once __DIR__ . '/includes/config.php';
$conn = getDbConnection();

// Get all cabang
$cabang_list = $conn->query("SELECT * FROM cabang ORDER BY nama_cabang")->fetch_all(MYSQLI_ASSOC);

// Get comparison mode
$comparison_mode = isset($_GET['mode']) ? $_GET['mode'] : 'cabang'; // 'cabang' or 'periode'
$selected_cabang = isset($_GET['cabang']) ? (int)$_GET['cabang'] : ($cabang_list[0]['id'] ?? 0);
$selected_periode_key = isset($_GET['periode']) ? trim($_GET['periode']) : '';

$comparison_data = [];
$periode_options = [];

function comparePeriodeChronological(array $a, array $b): int {
    $aStart = strtotime($a['periode_start'] ?? '1970-01-01');
    $bStart = strtotime($b['periode_start'] ?? '1970-01-01');
    if ($aStart !== $bStart) {
        return $aStart <=> $bStart;
    }

    $order = ['Sebelum BOPBTK' => 0, 'Sesudah BOPBTK' => 1];
    $aBop = $order[$a['bopbtk_periode'] ?? ''] ?? 99;
    $bBop = $order[$b['bopbtk_periode'] ?? ''] ?? 99;
    return $aBop <=> $bBop;
}

function formatPeriodeOptionLabel(string $start, string $end, ?string $bopbtk = null): string {
    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];

    $month = (int)date('m', strtotime($start));
    $year = date('Y', strtotime($start));
    $base = ($bulan[$month] ?? date('m', strtotime($start))) . ' ' . $year;

    if (!empty($bopbtk)) {
        $base .= ' (' . $bopbtk . ')';
    }

    return $base;
}

if ($comparison_mode === 'periode') {
    // Mode: Compare periods for single cabang
    $stmt = $conn->prepare("SELECT * FROM periode_laporan WHERE cabang_id = ? ORDER BY periode_start DESC, id DESC");
    $stmt->bind_param('i', $selected_cabang);
    $stmt->execute();
    $periode_list = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Latest 2 periods, displayed old (left) -> new (right)
    usort($periode_list, 'comparePeriodeChronological');
    $selected_periods = array_slice($periode_list, -2);

    $stmt = $conn->prepare("SELECT * FROM cabang WHERE id = ?");
    $stmt->bind_param('i', $selected_cabang);
    $stmt->execute();
    $selected_cabang_data = $stmt->get_result()->fetch_assoc();

    foreach ($selected_periods as $periode) {
        $stmt = $conn->prepare(" 
            SELECT 
                COUNT(DISTINCT plu) as total_sku,
                SUM(saldo_awal_value) as total_saldo_awal,
                SUM(penerimaan_supplier_value + penerimaan_produksi_value + penerimaan_lainlain_value) as total_penerimaan,
                SUM(pengeluaran_sales_value) as total_penjualan,
                SUM(pengeluaran_fg_value) as total_pengeluaran_fg,
                SUM(pengeluaran_ig_value) as total_pengeluaran_ig,
                SUM(retur_value) as total_retur,
                SUM(rusak_value) as total_rusak,
                SUM(lainlain_value) as total_lainlain,
                SUM(nkl_value) as total_nkl,
                SUM(koreksi_value) as total_koreksi,
                SUM(intransit_value) as total_intransit,
                SUM(saldo_akhir_value) as total_saldo_akhir,
                SUM(saldo_akhir_qty) as total_saldo_akhir_qty
            FROM inventory_data
            WHERE periode_id = ?
        ");
        $stmt->bind_param('i', $periode['id']);
        $stmt->execute();
        $summary = $stmt->get_result()->fetch_assoc();

        $comparison_data[] = [
            'cabang' => $selected_cabang_data,
            'periode' => $periode,
            'summary' => $summary
        ];
    }

    $page_title = 'Comparison Per Periode - LPP Dashboard';
    $navbar_title = 'Comparison Per Periode';
} else {
    // Mode: Compare cabang (default)
    $periode_option_query = "
        SELECT
            CONCAT(periode_start, '||', periode_end, '||', COALESCE(bopbtk_periode, '')) as periode_key,
            periode_start,
            periode_end,
            bopbtk_periode,
            COUNT(DISTINCT cabang_id) as total_cabang
        FROM periode_laporan
        GROUP BY periode_start, periode_end, bopbtk_periode
        ORDER BY periode_start DESC, periode_end DESC,
                 FIELD(bopbtk_periode, 'Sebelum BOPBTK', 'Sesudah BOPBTK')
    ";
    $periode_options = $conn->query($periode_option_query)->fetch_all(MYSQLI_ASSOC);

    if ($selected_periode_key === '' && !empty($periode_options)) {
        $selected_periode_key = $periode_options[0]['periode_key'];
    }

    $selected_start = null;
    $selected_end = null;
    $selected_bopbtk = null;
    if (strpos($selected_periode_key, '||') !== false) {
        $parts = explode('||', $selected_periode_key);
        if (count($parts) >= 3) {
            $selected_start = $parts[0];
            $selected_end = $parts[1];
            $selected_bopbtk = $parts[2];
        }
    }

    foreach ($cabang_list as $cabang) {
        if ($selected_start && $selected_end && $selected_bopbtk !== null) {
            $stmt = $conn->prepare(" 
                SELECT *
                FROM periode_laporan
                WHERE cabang_id = ?
                  AND periode_start = ?
                  AND periode_end = ?
                  AND bopbtk_periode <=> ?
                ORDER BY id DESC
                LIMIT 1
            ");
            $stmt->bind_param('isss', $cabang['id'], $selected_start, $selected_end, $selected_bopbtk);
        } else {
            $stmt = $conn->prepare("SELECT * FROM periode_laporan WHERE cabang_id = ? ORDER BY periode_start DESC LIMIT 1");
            $stmt->bind_param('i', $cabang['id']);
        }

        $stmt->execute();
        $periode = $stmt->get_result()->fetch_assoc();

        if ($periode) {
            $stmt = $conn->prepare(" 
                SELECT 
                    COUNT(DISTINCT plu) as total_sku,
                    SUM(saldo_awal_value) as total_saldo_awal,
                    SUM(penerimaan_supplier_value + penerimaan_produksi_value + penerimaan_lainlain_value) as total_penerimaan,
                    SUM(pengeluaran_sales_value) as total_penjualan,
                    SUM(pengeluaran_fg_value) as total_pengeluaran_fg,
                    SUM(pengeluaran_ig_value) as total_pengeluaran_ig,
                    SUM(retur_value) as total_retur,
                    SUM(rusak_value) as total_rusak,
                    SUM(lainlain_value) as total_lainlain,
                    SUM(nkl_value) as total_nkl,
                    SUM(koreksi_value) as total_koreksi,
                    SUM(intransit_value) as total_intransit,
                    SUM(saldo_akhir_value) as total_saldo_akhir,
                    SUM(saldo_akhir_qty) as total_saldo_akhir_qty
                FROM inventory_data
                WHERE periode_id = ?
            ");
            $stmt->bind_param('i', $periode['id']);
            $stmt->execute();
            $summary = $stmt->get_result()->fetch_assoc();

            $comparison_data[] = [
                'cabang' => $cabang,
                'periode' => $periode,
                'summary' => $summary
            ];
        }
    }

    $page_title = 'Comparison Antar Cabang - LPP Dashboard';
    $navbar_title = 'Comparison Antar Cabang';
}

function rankByField($data, $field) {
    $values = array_column(array_column($data, 'summary'), $field);
    arsort($values);
    $ranks = array_flip(array_keys($values));
    return $ranks;
}

$rankings = [
    'penjualan' => rankByField($comparison_data, 'total_penjualan'),
    'saldo_akhir' => rankByField($comparison_data, 'total_saldo_akhir'),
];

if (!defined('LPP_PARTIAL')) {
    require_once __DIR__ . '/includes/header.php';
}
?>

        <div class="control-panel">
            <form id="comparisonForm" method="GET">
                <div class="control-section">
                    <div class="section-title">Mode Perbandingan</div>
                    <div class="mode-selector">
                        <div class="mode-option <?= $comparison_mode === 'cabang' ? 'active' : '' ?>" data-mode="cabang">
                            <div class="icon"><i class="fa-solid fa-industry"></i></div>
                            <div class="label">Antar Cabang</div>
                        </div>
                        <div class="mode-option <?= $comparison_mode === 'periode' ? 'active' : '' ?>" data-mode="periode">
                            <div class="icon"><i class="fa-regular fa-calendar-days"></i></div>
                            <div class="label">Per Periode</div>
                        </div>
                    </div>
                    <input type="hidden" name="mode" id="mode" value="<?= $comparison_mode ?>">
                </div>

                <?php if ($comparison_mode === 'periode'): ?>
                    <div class="control-section">
                        <div class="section-title">Pilih Cabang</div>
                        <div class="control-grid">
                            <div class="form-group">
                                <label>Cabang</label>
                                <select name="cabang" class="form-control">
                                    <?php foreach($cabang_list as $cab): ?>
                                        <option value="<?= $cab['id'] ?>" <?= $cab['id'] == $selected_cabang ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($cab['nama_cabang']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="control-section">
                        <div class="section-title">Pilih Periode</div>
                        <div class="control-grid">
                            <div class="form-group">
                                <label>Periode</label>
                                <select name="periode" class="form-control">
                                    <?php foreach($periode_options as $opt): ?>
                                        <option value="<?= htmlspecialchars($opt['periode_key']) ?>" <?= $opt['periode_key'] === $selected_periode_key ? 'selected' : '' ?>>
                                            <?= htmlspecialchars(formatPeriodeOptionLabel($opt['periode_start'], $opt['periode_end'], $opt['bopbtk_periode'])) ?> (<?= (int)$opt['total_cabang'] ?> cabang)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </form>
        </div>

        <div class="comparison-grid">
            <?php foreach($comparison_data as $idx => $data): ?>
                <?php
                $cabang = $data['cabang'];
                $periode = $data['periode'];
                $summary = $data['summary'];
                $periode_position_label = '';
                if ($comparison_mode === 'periode' && count($comparison_data) === 2) {
                    $periode_position_label = $idx === 0 ? 'Periode Lama' : 'Periode Baru';
                }
                ?>
                <div class="cabang-card">
                    <div class="cabang-header">
                        <div class="cabang-name"><?= htmlspecialchars($cabang['nama_cabang']) ?></div>
                        <div class="cabang-code"><?= htmlspecialchars($cabang['kode_cabang']) ?></div>
                    </div>

                    <div class="cabang-periode">
                        <?php if ($periode_position_label !== ''): ?>
                            <div style="font-weight: 700; color: #334155; margin-bottom: 0.35rem;"><?= $periode_position_label ?></div>
                        <?php endif; ?>
                        <?= formatTanggal($periode['periode_start']) ?> - <?= formatTanggal($periode['periode_end']) ?>
                        <br>
                        <span style="background: <?= strpos($periode['bopbtk_periode'], 'Sebelum') !== false ? '#3b82f6' : '#8b5cf6' ?>; color: white; padding: 0.3rem 0.6rem; border-radius: 3px; font-size: 0.75rem; display: inline-block; margin-top: 0.5rem;">
                            <?= htmlspecialchars($periode['bopbtk_periode']) ?>
                        </span>
                    </div>

                    <div class="metric">
                        <span class="metric-label">Total Item</span>
                        <span class="metric-value"><?= number_format($summary['total_sku']) ?></span>
                    </div>

                    <div class="metric">
                        <span class="metric-label">Saldo Awal</span>
                        <span class="metric-value positive"><?= formatRupiah($summary['total_saldo_awal']) ?></span>
                    </div>

                    <div class="metric">
                        <span class="metric-label">Penerimaan</span>
                        <span class="metric-value positive"><?= formatRupiah($summary['total_penerimaan']) ?></span>
                    </div>

                    <div class="metric">
                        <span class="metric-label">Penjualan</span>
                        <span class="metric-value positive">
                            <?= formatRupiah($summary['total_penjualan']) ?>
                            <?php
                            $rank = ($rankings['penjualan'][$idx] ?? null);
                            if ($rank !== null) {
                                $rank += 1;
                            }
                            if ($rank !== null && $rank <= 3):
                            ?>
                                <span class="rank-badge rank-<?= $rank ?>">#<?= $rank ?></span>
                            <?php endif; ?>
                        </span>
                    </div>

                    <div class="metric">
                        <span class="metric-label">Pengeluaran FG</span>
                        <span class="metric-value negative"><?= formatRupiah($summary['total_pengeluaran_fg']) ?></span>
                    </div>

                    <div class="metric">
                        <span class="metric-label">Pengeluaran IG</span>
                        <span class="metric-value negative"><?= formatRupiah($summary['total_pengeluaran_ig']) ?></span>
                    </div>

                    <div class="metric">
                        <span class="metric-label">Retur</span>
                        <span class="metric-value negative"><?= formatRupiah($summary['total_retur']) ?></span>
                    </div>

                    <div class="metric">
                        <span class="metric-label">Rusak</span>
                        <span class="metric-value negative"><?= formatRupiah($summary['total_rusak']) ?></span>
                    </div>

                    <div class="metric">
                        <span class="metric-label">Lain-lain</span>
                        <span class="metric-value negative"><?= formatRupiah($summary['total_lainlain']) ?></span>
                    </div>

                    <div class="metric">
                        <span class="metric-label">NKL</span>
                        <span class="metric-value negative"><?= formatRupiah($summary['total_nkl']) ?></span>
                    </div>

                    <div class="metric">
                        <span class="metric-label">Koreksi</span>
                        <span class="metric-value negative"><?= formatRupiah($summary['total_koreksi']) ?></span>
                    </div>

                    <div class="metric">
                        <span class="metric-label">Intransit</span>
                        <span class="metric-value negative"><?= formatRupiah($summary['total_intransit']) ?></span>
                    </div>

                    <div class="metric">
                        <span class="metric-label">Saldo Akhir</span>
                        <span class="metric-value positive">
                            <?= formatRupiah($summary['total_saldo_akhir']) ?>
                            <?php
                            $rank = ($rankings['saldo_akhir'][$idx] ?? null);
                            if ($rank !== null) {
                                $rank += 1;
                            }
                            if ($rank !== null && $rank <= 3):
                            ?>
                                <span class="rank-badge rank-<?= $rank ?>">#<?= $rank ?></span>
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="table-card">
            <h2><?= $comparison_mode === 'periode' ? 'Perbandingan Periode' : 'Ranking Cabang' ?></h2>
            <table>
                <thead>
                    <tr>
                        <?php if ($comparison_mode === 'cabang'): ?>
                            <th>Rank</th>
                            <th>Cabang</th>
                            <th>Status BOPBTK</th>
                        <?php else: ?>
                            <th>Periode</th>
                            <th>Tanggal</th>
                            <th>Status BOPBTK</th>
                        <?php endif; ?>
                        <th>Total Penjualan</th>
                        <th>Pengeluaran FG</th>
                        <th>Pengeluaran IG</th>
                        <th>Koreksi</th>
                        <th>Market Share / Perubahan</th>
                        <th>Saldo Akhir</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($comparison_mode === 'cabang') {
                        usort($comparison_data, function($a, $b) {
                            return $b['summary']['total_penjualan'] <=> $a['summary']['total_penjualan'];
                        });
                    } else {
                        usort($comparison_data, function($a, $b) {
                            return comparePeriodeChronological($a['periode'], $b['periode']);
                        });
                    }

                    $total_penjualan_all = array_sum(array_column(array_column($comparison_data, 'summary'), 'total_penjualan'));

                    foreach($comparison_data as $idx => $data):
                        $cabang = $data['cabang'];
                        $periode = $data['periode'];
                        $summary = $data['summary'];
                        $metric = $total_penjualan_all > 0 ? ($summary['total_penjualan'] / $total_penjualan_all * 100) : 0;
                    ?>
                        <tr>
                            <?php if ($comparison_mode === 'cabang'): ?>
                                <td>
                                    <?php if($idx < 3): ?>
                                        <span class="rank-badge rank-<?= $idx+1 ?>">#<?= $idx+1 ?></span>
                                    <?php else: ?>
                                        #<?= $idx+1 ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($cabang['nama_cabang']) ?></strong>
                                    <span style="color: #999; margin-left: 0.5rem;">(<?= htmlspecialchars($cabang['kode_cabang']) ?>)</span>
                                </td>
                            <?php else: ?>
                                <td>
                                    <strong><?= formatTanggal($periode['periode_start']) ?></strong>
                                </td>
                                <td>
                                    <small style="color: #666;">
                                        <?= formatTanggal($periode['periode_start']) ?> s/d <?= formatTanggal($periode['periode_end']) ?>
                                    </small>
                                </td>
                            <?php endif; ?>
                            <td>
                                <span style="background: <?= strpos($periode['bopbtk_periode'], 'Sebelum') !== false ? '#3b82f6' : '#8b5cf6' ?>; color: white; padding: 0.3rem 0.6rem; border-radius: 3px; font-size: 0.8rem;">
                                    <?= htmlspecialchars($periode['bopbtk_periode']) ?>
                                </span>
                            </td>
                            <td><strong><?= formatRupiah($summary['total_penjualan']) ?></strong></td>
                            <td><?= formatRupiah($summary['total_pengeluaran_fg']) ?></td>
                            <td><?= formatRupiah($summary['total_pengeluaran_ig']) ?></td>
                            <td><?= formatRupiah($summary['total_koreksi']) ?></td>
                            <td>
                                <div><?= number_format($metric, 1) ?>%</div>
                                <div class="stat-bar">
                                    <div class="stat-bar-fill" style="width: <?= $metric ?>%"></div>
                                </div>
                            </td>
                            <td><?= formatRupiah($summary['total_saldo_akhir']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

<script type="module" src="assets/js/comparison/app.js"></script>
<?php if (!defined('LPP_PARTIAL')) { require_once __DIR__ . '/includes/footer.php'; } ?>

