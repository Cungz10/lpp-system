<?php
/**
 * InventoryController
 * Handle POST action=getData
 * Mengembalikan data inventory dengan filter + aggregation
 */
class InventoryController {

    private mysqli $conn;

    // Kolom yang boleh diselect (whitelist untuk keamanan)
    private const ALLOWED_COLUMNS = [
        'plu', 'nama_barang', 'satuan', 'acost',
        'saldo_awal_qty', 'saldo_awal_value',
        'saldo_akhir_qty', 'saldo_akhir_value',
        'penerimaan_supplier_qty', 'penerimaan_supplier_value',
        'penerimaan_produksi_qty', 'penerimaan_produksi_value',
        'penerimaan_lainlain_qty', 'penerimaan_lainlain_value',
        'pengeluaran_ig_qty', 'pengeluaran_ig_value',
        'pengeluaran_fg_qty', 'pengeluaran_fg_value',
        'pengeluaran_sales_qty', 'pengeluaran_sales_value',
        'retur_qty', 'retur_value',
        'rusak_qty', 'rusak_value',
        'lainlain_qty', 'lainlain_value',
        'nkl_qty', 'nkl_value',
        'koreksi_qty', 'koreksi_value',
        'intransit_qty', 'intransit_value',
    ];

    public function __construct(mysqli $conn) {
        $this->conn = $conn;
    }

    public function getData(): void {
        $filters    = $this->parseFilters();
        $columns    = $this->parseColumns();
        $aggType    = $this->parseAggregationType();

        [$where, $params, $types] = $this->buildWhere($filters);

        if ($aggType === 'kategori') {
            $data = $this->queryKategori($where, $params, $types);
        } else {
            $data = $this->queryDetail($where, $params, $types, $columns);
        }

        echo json_encode([
            'success'         => true,
            'count'           => count($data),
            'data'            => $data,
            'aggregationType' => $aggType,
        ]);
    }

    // ──────────────────────────────────────────────
    private function parseFilters(): array {
        $cabang_ids = [];
        if (!empty($_POST['cabang_ids'])) {
            $raw = json_decode($_POST['cabang_ids'], true);
            if (is_array($raw)) {
                $cabang_ids = array_map('intval', $raw);
            }
        }
        // Support format lama cabang_id tunggal
        if (empty($cabang_ids) && !empty($_POST['cabang_id'])) {
            $cabang_ids = [(int)$_POST['cabang_id']];
        }

        return [
            'cabang_ids'     => $cabang_ids,
            'periode_id'     => $_POST['periode_id']     ?? null,
            'kategori_id'    => isset($_POST['kategori_id'])    ? (int)$_POST['kategori_id']    : null,
            'plu'            => $_POST['plu']            ?? null,
            'nama_barang'    => $_POST['nama_barang']    ?? null,
            'bopbtk_periode' => $_POST['bopbtk_periode'] ?? null,
        ];
    }

    private function parseColumns(): array {
        if (empty($_POST['columns'])) return [];
        $raw = json_decode($_POST['columns'], true);
        if (!is_array($raw)) return [];
        // Whitelist — tolak kolom tidak dikenal
        return array_values(array_filter($raw, fn($c) => in_array($c, self::ALLOWED_COLUMNS, true)));
    }

    private function parseAggregationType(): string {
        if (empty($_POST['aggregation'])) return 'detail';
        $agg = json_decode($_POST['aggregation'], true);
        return ($agg['type'] ?? 'detail') === 'kategori' ? 'kategori' : 'detail';
    }

    private function buildWhere(array $f): array {
        $where  = '1=1';
        $params = [];
        $types  = '';

        // Cabang
        if (!empty($f['cabang_ids'])) {
            $ph     = implode(',', array_fill(0, count($f['cabang_ids']), '?'));
            $where .= " AND pl.cabang_id IN ($ph)";
            $params = array_merge($params, $f['cabang_ids']);
            $types .= str_repeat('i', count($f['cabang_ids']));
        }

        // Periode — bisa composite key (||) atau integer id
        if (!empty($f['periode_id'])) {
            if (str_contains((string)$f['periode_id'], '||')) {
                $parts  = explode('||', $f['periode_id']);
                $where .= " AND pl.periode_start = ? AND pl.periode_end = ?";
                $params[] = $parts[0];
                $params[] = $parts[1];
                $types  .= 'ss';
                if (!empty($parts[2])) {
                    $where  .= " AND pl.bopbtk_periode = ?";
                    $params[] = $parts[2];
                    $types  .= 's';
                }
            } else {
                $where .= " AND inv.periode_id = ?";
                $params[] = (int)$f['periode_id'];
                $types  .= 'i';
            }
        }

        // BOPBTK (hanya jika periode belum spesifik)
        if (!empty($f['bopbtk_periode']) && empty($f['periode_id'])) {
            $where  .= " AND pl.bopbtk_periode = ?";
            $params[] = $f['bopbtk_periode'];
            $types  .= 's';
        }

        // Kategori
        if (!empty($f['kategori_id'])) {
            $where  .= " AND inv.kategori_id = ?";
            $params[] = $f['kategori_id'];
            $types  .= 'i';
        }

        // PLU search
        if (!empty($f['plu'])) {
            $where  .= " AND inv.plu LIKE ?";
            $params[] = '%' . $f['plu'] . '%';
            $types  .= 's';
        }

        // Nama barang search
        if (!empty($f['nama_barang'])) {
            $where  .= " AND inv.nama_barang LIKE ?";
            $params[] = '%' . $f['nama_barang'] . '%';
            $types  .= 's';
        }

        return [$where, $params, $types];
    }

    // ──────────────────────────── QUERIES ────────────────────────────

    private function queryKategori(string $where, array $params, string $types): array {
        $sql = "
            SELECT
                k.id AS kategori_id,
                k.nama_kategori,
                COUNT(DISTINCT inv.plu)                          AS total_sku,
                COALESCE(SUM(inv.saldo_awal_qty),0)              AS saldo_awal_qty,
                COALESCE(SUM(inv.saldo_awal_value),0)            AS saldo_awal_value,
                COALESCE(SUM(inv.saldo_akhir_qty),0)             AS saldo_akhir_qty,
                COALESCE(SUM(inv.saldo_akhir_value),0)           AS saldo_akhir_value,
                COALESCE(SUM(inv.nkl_value),0)                   AS nkl_value,
                COALESCE(SUM(inv.nkl_qty),0)                     AS nkl_qty,
                COALESCE(SUM(inv.lainlain_value),0)              AS lainlain_value,
                COALESCE(SUM(inv.rusak_value),0)                 AS rusak_value,
                COALESCE(SUM(inv.penerimaan_supplier_qty),0)     AS penerimaan_supplier_qty,
                COALESCE(SUM(inv.penerimaan_supplier_value),0)   AS penerimaan_supplier_value,
                COALESCE(SUM(inv.pengeluaran_sales_qty),0)       AS pengeluaran_sales_qty,
                COALESCE(SUM(inv.pengeluaran_sales_value),0)     AS pengeluaran_sales_value,
                COALESCE(SUM(inv.koreksi_qty),0)                 AS koreksi_qty,
                COALESCE(SUM(inv.koreksi_value),0)               AS koreksi_value
            FROM inventory_data inv
            JOIN periode_laporan pl ON inv.periode_id = pl.id
            JOIN cabang c           ON pl.cabang_id   = c.id
            LEFT JOIN kategori_plu k ON inv.kategori_id = k.id
            WHERE $where
            GROUP BY k.id, k.nama_kategori
            ORDER BY k.nama_kategori
        ";

        return $this->execQuery($sql, $params, $types, true);
    }

    private function queryDetail(string $where, array $params, string $types, array $columns): array {
        // Base columns selalu ada
        $base = ['c.kode_cabang', 'inv.plu', 'inv.nama_barang', 'k.nama_kategori', 'inv.satuan', 'inv.acost'];

        // Kolom tambahan dari request (sudah diwhitelist)
        $extra = array_map(fn($c) => "inv.$c", array_diff($columns, ['satuan', 'acost', 'nama_kategori', 'kode_cabang']));

        $select = implode(', ', array_unique(array_merge($base, $extra)));

        $sql = "
            SELECT $select
            FROM inventory_data inv
            JOIN periode_laporan pl ON inv.periode_id = pl.id
            JOIN cabang c           ON pl.cabang_id   = c.id
            LEFT JOIN kategori_plu k ON inv.kategori_id = k.id
            WHERE $where
            ORDER BY inv.plu
            LIMIT 1000
        ";

        return $this->execQuery($sql, $params, $types);
    }

    private function execQuery(string $sql, array $params, string $types, bool $addNo = false): array {
        $stmt = $this->conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();

        $data  = [];
        $rowNo = 1;
        while ($row = $result->fetch_assoc()) {
            if ($addNo) $row['no'] = $rowNo++;
            $data[] = $row;
        }
        return $data;
    }
}
