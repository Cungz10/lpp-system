<?php
require_once __DIR__ . '/includes/config.php';
requireRole('admin');
$conn = getDbConnection();

$message = '';
$message_type = '';

// Handle DELETE
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Check if cabang has data
    $check = $conn->prepare("SELECT COUNT(*) as count FROM periode_laporan WHERE cabang_id = ?");
    $check->bind_param('i', $id);
    $check->execute();
    $result = $check->get_result()->fetch_assoc();
    
    if ($result['count'] > 0) {
        $message = 'Tidak bisa hapus cabang yang sudah memiliki data!';
        $message_type = 'error';
    } else {
        $stmt = $conn->prepare("DELETE FROM cabang WHERE id = ?");
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            $message = 'Cabang berhasil dihapus!';
            $message_type = 'success';
        }
    }
}

// Handle ADD/EDIT
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'] ?? 0;
    $kode_cabang = strtoupper(trim($_POST['kode_cabang']));
    $nama_cabang = trim($_POST['nama_cabang']);
    $kota = trim($_POST['kota']);
    
    if (empty($kode_cabang) || empty($nama_cabang)) {
        $message = 'Kode cabang dan nama cabang harus diisi!';
        $message_type = 'error';
    } else {
        if ($id > 0) {
            // UPDATE
            $stmt = $conn->prepare("UPDATE cabang SET kode_cabang = ?, nama_cabang = ?, kota = ? WHERE id = ?");
            $stmt->bind_param('sssi', $kode_cabang, $nama_cabang, $kota, $id);
            if ($stmt->execute()) {
                $message = 'Cabang berhasil diupdate!';
                $message_type = 'success';
            }
        } else {
            // INSERT
            $stmt = $conn->prepare("INSERT INTO cabang (kode_cabang, nama_cabang, kota) VALUES (?, ?, ?)");
            $stmt->bind_param('sss', $kode_cabang, $nama_cabang, $kota);
            if ($stmt->execute()) {
                $message = 'Cabang berhasil ditambahkan!';
                $message_type = 'success';
            } else {
                if ($conn->errno == 1062) { // Duplicate entry
                    $message = 'Kode cabang sudah ada!';
                    $message_type = 'error';
                }
            }
        }
    }
}

// Get cabang for edit
$edit_cabang = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM cabang WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $edit_cabang = $stmt->get_result()->fetch_assoc();
}

// Get all cabang
$cabang_query = "
    SELECT c.*, 
           COUNT(DISTINCT pl.id) as total_periode,
           (SELECT COUNT(*) FROM inventory_data inv 
            JOIN periode_laporan pl2 ON inv.periode_id = pl2.id 
            WHERE pl2.cabang_id = c.id) as total_items
    FROM cabang c
    LEFT JOIN periode_laporan pl ON c.id = pl.cabang_id
    GROUP BY c.id
    ORDER BY c.nama_cabang
";
$cabang_list = $conn->query($cabang_query)->fetch_all(MYSQLI_ASSOC);

// Set page title and navbar info
$page_title = 'Kelola Cabang - LPP Dashboard';
$navbar_title = '🏢 Kelola Cabang';

// Include header dengan navbar dan menu-tabs
if (!defined('LPP_PARTIAL')) {
    require_once __DIR__ . '/includes/header.php';
}
?>
        
        <!-- Alert Messages -->
        <?php if ($message): ?>
            <div class="alert alert-<?= $message_type ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>
        
        <!-- Form Add/Edit -->
        <div class="card">
            <h2><?= $edit_cabang ? '✏️ Edit Cabang' : '➕ Tambah Cabang Baru' ?></h2>
            
            <form method="POST">
                <input type="hidden" name="id" value="<?= $edit_cabang['id'] ?? 0 ?>">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="kode_cabang">Kode Cabang *</label>
                        <input type="text" name="kode_cabang" id="kode_cabang" 
                               value="<?= htmlspecialchars($edit_cabang['kode_cabang'] ?? '') ?>" 
                               placeholder="BDL" 
                               maxlength="20" 
                               style="text-transform: uppercase;"
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="nama_cabang">Nama Cabang *</label>
                        <input type="text" name="nama_cabang" id="nama_cabang" 
                               value="<?= htmlspecialchars($edit_cabang['nama_cabang'] ?? '') ?>" 
                               placeholder="Bandar Lampung" 
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="kota">Kota</label>
                        <input type="text" name="kota" id="kota" 
                               value="<?= htmlspecialchars($edit_cabang['kota'] ?? '') ?>" 
                               placeholder="Bandar Lampung">
                    </div>
                </div>
                
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">
                        <?= $edit_cabang ? '💾 Update' : '➕ Tambah' ?>
                    </button>
                    <?php if ($edit_cabang): ?>
                        <a href="cabang.php" class="btn btn-secondary">❌ Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- List Cabang -->
        <div class="card">
            <h2>📋 Daftar Cabang</h2>
            
            <?php if (empty($cabang_list)): ?>
                <p style="text-align: center; color: #999; padding: 2rem;">Belum ada data cabang</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Cabang</th>
                            <th>Kota</th>
                            <th>Statistik</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($cabang_list as $cabang): ?>
                            <tr>
                                <td>
                                    <span class="badge"><?= htmlspecialchars($cabang['kode_cabang']) ?></span>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($cabang['nama_cabang']) ?></strong>
                                </td>
                                <td><?= htmlspecialchars($cabang['kota'] ?: '-') ?></td>
                                <td>
                                    <div class="stats">
                                        📅 <?= $cabang['total_periode'] ?> periode
                                        &nbsp;|&nbsp;
                                        📦 <?= number_format($cabang['total_items']) ?> items
                                    </div>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <a href="?edit=<?= $cabang['id'] ?>" class="btn btn-edit">✏️ Edit</a>
                                        <?php if ($cabang['total_periode'] == 0): ?>
                                            <a href="?delete=<?= $cabang['id'] ?>" 
                                               class="btn btn-danger" 
                                               >
                                                🗑️ Hapus
                                            </a>
                                        <?php else: ?>
                                            <button class="btn btn-danger" 
                                                    disabled 
                                                    title="Tidak bisa dihapus, sudah ada data"
                                                    style="opacity: 0.5; cursor: not-allowed;">
                                                🔒 Hapus
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
<script type="module" src="assets/js/cabang/app.js"></script>
<?php if (!defined('LPP_PARTIAL')) { require_once __DIR__ . '/includes/footer.php'; } ?>