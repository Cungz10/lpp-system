<?php
/**
 * MasterDataController
 * Handle GET action=getMasterData
 * Mengembalikan cabang, kategori, dan periode (dengan optional filter)
 */
class MasterDataController {

    private mysqli $conn;

    public function __construct(mysqli $conn) {
        $this->conn = $conn;
    }

    public function getMasterData(): void {
        $cabang_id     = isset($_GET['cabang_id'])     ? (int)$_GET['cabang_id']              : null;
        $bopbtk_periode = isset($_GET['bopbtk_periode']) ? trim($_GET['bopbtk_periode'])       : null;

        echo json_encode([
            'success'  => true,
            'cabang'   => $this->getCabang(),
            'kategori' => $this->getKategori(),
            'periode'  => $this->getPeriode($cabang_id, $bopbtk_periode),
        ]);
    }

    // ──────────────────────────────────────────────
    private function getCabang(): array {
        $rows   = [];
        $result = $this->conn->query(
            "SELECT id, kode_cabang, nama_cabang FROM cabang ORDER BY nama_cabang"
        );
        if ($result) {
            while ($row = $result->fetch_assoc()) $rows[] = $row;
        }
        return $rows;
    }

    private function getKategori(): array {
        $rows   = [];
        $result = $this->conn->query(
            "SELECT id, kode_kategori, nama_kategori FROM kategori_plu ORDER BY nama_kategori"
        );
        if ($result) {
            while ($row = $result->fetch_assoc()) $rows[] = $row;
        }
        return $rows;
    }

    private function getPeriode(?int $cabang_id, ?string $bopbtk): array {
        $rows = [];

        if ($cabang_id) {
            // Periode milik satu cabang
            $sql    = "SELECT id, periode_start, periode_end, bopbtk_periode
                       FROM periode_laporan
                       WHERE cabang_id = ?";
            $params = [$cabang_id];
            $types  = 'i';

            if ($bopbtk) {
                $sql    .= " AND bopbtk_periode = ?";
                $params[] = $bopbtk;
                $types  .= 's';
            }

            $sql .= " ORDER BY periode_start DESC";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();

        } else {
            // Semua cabang → unique date range + bopbtk (composite key pakai ||)
            $sql = "SELECT
                        CONCAT(periode_start,'||',periode_end,'||',COALESCE(bopbtk_periode,'')) AS id,
                        periode_start, periode_end, bopbtk_periode
                    FROM periode_laporan";

            if ($bopbtk) {
                $sql  .= " WHERE bopbtk_periode = ?";
                $stmt  = $this->conn->prepare($sql . " GROUP BY periode_start, periode_end, bopbtk_periode ORDER BY periode_start DESC");
                $stmt->bind_param('s', $bopbtk);
                $stmt->execute();
                $result = $stmt->get_result();
            } else {
                $result = $this->conn->query(
                    $sql . " GROUP BY periode_start, periode_end, bopbtk_periode ORDER BY periode_start DESC"
                );
            }
        }

        if ($result) {
            while ($row = $result->fetch_assoc()) $rows[] = $row;
        }
        return $rows;
    }
}
