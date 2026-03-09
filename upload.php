<?php
require_once __DIR__ . '/includes/config.php';
requirePermission('upload_data');
$conn = getDbConnection();

// Get all cabang for dropdown
$cabang_list = $conn->query("SELECT * FROM cabang ORDER BY nama_cabang")->fetch_all(MYSQLI_ASSOC);

$message = '';
$message_type = '';

// Handle delete request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'delete') {
    $periode_id = (int)$_POST['periode_id'] ?? 0;
    
    if ($periode_id > 0) {
        try {
            // Get the periode_laporan first (for validation)
            $check_query = "SELECT id, cabang_id FROM periode_laporan WHERE id = ?";
            $check_stmt = $conn->prepare($check_query);
            $check_stmt->bind_param('i', $periode_id);
            $check_stmt->execute();
            $result = $check_stmt->get_result();
            
            if ($result->num_rows > 0) {
                // Delete related inventory_data first (foreign key constraint)
                $delete_inventory = "DELETE FROM inventory_data WHERE periode_id = ?";
                $stmt_inventory = $conn->prepare($delete_inventory);
                $stmt_inventory->bind_param('i', $periode_id);
                $stmt_inventory->execute();
                
                // Delete periode_laporan
                $delete_periode = "DELETE FROM periode_laporan WHERE id = ?";
                $stmt_periode = $conn->prepare($delete_periode);
                $stmt_periode->bind_param('i', $periode_id);
                $stmt_periode->execute();
                
                $message = '✅ Data berhasil dihapus!';
                $message_type = 'success';
                logActivity(getCurrentUserId(), 'DELETE_UPLOAD', "Deleted upload ID: $periode_id", $conn);
            } else {
                $message = '❌ Data tidak ditemukan!';
                $message_type = 'error';
            }
        } catch (Exception $e) {
            $message = '❌ Error saat menghapus: ' . (DEBUG_MODE ? $e->getMessage() : 'Tidak bisa dihapus');
            $message_type = 'error';
        }
    } else {
        $message = '❌ ID tidak valid!';
        $message_type = 'error';
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['excel_file'])) {
    $cabang_id = $_POST['cabang_id'] ?? 0;
    $periode_start = $_POST['periode_start'] ?? '';
    $periode_end = $_POST['periode_end'] ?? '';
    $bopbtk_periode = $_POST['bopbtk_periode'] ?? 'Sebelum BOPBTK';
    
    // Validation
    if ($cabang_id == 0) {
        $message = 'Pilih cabang terlebih dahulu!';
        $message_type = 'error';
    } elseif (empty($periode_start) || empty($periode_end)) {
        $message = 'Periode harus diisi!';
        $message_type = 'error';
    } elseif (empty($bopbtk_periode)) {
        $message = 'Pilih status BOPBTK!';
        $message_type = 'error';
    } elseif ($_FILES['excel_file']['error'] != UPLOAD_ERR_OK) {
        $message = 'Error uploading file!';
        $message_type = 'error';
    } else {
        $file_tmp = $_FILES['excel_file']['tmp_name'];
        $file_name = $_FILES['excel_file']['name'];
        $file_size = $_FILES['excel_file']['size'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        // Validation: Check file extension
        if ($file_ext != 'xlsx') {
            $message = '❌ Hanya file .xlsx yang diperbolehkan! (Anda upload: ' . htmlspecialchars($file_ext) . ')';
            $message_type = 'error';
        } 
        // Validation: Check file size (max 50MB)
        elseif ($file_size > 50 * 1024 * 1024) {
            $message = '❌ Ukuran file terlalu besar! Maksimal 50MB.';
            $message_type = 'error';
        }
        // Validation: Check if file exists
        elseif (!file_exists($file_tmp)) {
            $message = '❌ File temporary tidak ditemukan!';
            $message_type = 'error';
        }
        else {
            // Create uploads directory if not exists
            $upload_dir = __DIR__ . '/../uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            // Generate unique filename
            $new_filename = 'upload_' . time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file_name);
            $upload_path = $upload_dir . $new_filename;
            
            // Move uploaded file
            if (move_uploaded_file($file_tmp, $upload_path)) {
                // Verify file was actually moved and is readable
                if (!file_exists($upload_path) || !is_readable($upload_path)) {
                    $message = '❌ File berhasil diupload tapi tidak bisa dibaca!';
                    $message_type = 'error';
                } else {
                    // Verify it's a valid ZIP file (XLSX is ZIP)
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime_type = finfo_file($finfo, $upload_path);
                    finfo_close($finfo);
                    
                    if ($mime_type !== 'application/zip' && $mime_type !== 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet') {
                        @unlink($upload_path);
                        $message = '❌ File bukan Excel yang valid! MIME type: ' . htmlspecialchars($mime_type);
                        $message_type = 'error';
                    } else {
                        // Call Python script to process
                        $python_script = realpath(__DIR__ . '/../scripts/process_upload.py');
                        
                        // Check if Python script exists
                        if (!$python_script || !file_exists($python_script)) {
                            @unlink($upload_path);
                            $message = '❌ Script processor tidak ditemukan!';
                            $message_type = 'error';
                        } else {
                            // Convert to real absolute path
                            $upload_path_real = realpath($upload_path);
                            
                            if (!$upload_path_real) {
                                @unlink($upload_path);
                                $message = '❌ File path tidak valid!';
                                $message_type = 'error';
                            } else {
                                // Use proper escaping for Windows compatibility
                                $upload_path_escaped = escapeshellarg($upload_path_real);
                                $python_script_escaped = escapeshellarg($python_script);
                                $cabang_id_escaped = escapeshellarg($cabang_id);
                                $periode_start_escaped = escapeshellarg($periode_start);
                                $periode_end_escaped = escapeshellarg($periode_end);
                                $bopbtk_periode_escaped = escapeshellarg($bopbtk_periode);
                                
                                // Try python3 first, fallback to python
                                $command = "python3 $python_script_escaped $upload_path_escaped $cabang_id_escaped $periode_start_escaped $periode_end_escaped $bopbtk_periode_escaped 2>&1";
                                exec($command, $output, $return_var);
                                
                                // If python3 not found (return code 1 on Windows), try python
                                if ($return_var != 0) {
                                    $command = "python $python_script_escaped $upload_path_escaped $cabang_id_escaped $periode_start_escaped $periode_end_escaped $bopbtk_periode_escaped 2>&1";
                                    exec($command, $output, $return_var);
                                }
                                
                                // Check result
                                if ($return_var == 0) {
                                    $message = '✅ File berhasil diupload dan diproses!';
                                    $message_type = 'success';
                                    
                                    // Delete uploaded file after successful processing
                                    @unlink($upload_path);
                                } else {
                                    // Show more detailed error
                                    $error_output = implode("\n", $output);
                                    if (stripos($error_output, 'BadZipFile') !== false || stripos($error_output, 'not a zip file') !== false) {
                                        $message = '❌ File Excel tidak valid atau corrupted! Pastikan format .xlsx benar.';
                                    } elseif (stripos($error_output, 'No module named') !== false) {
                                        $message = '❌ Python dependency tidak lengkap! Hubungi admin.';
                                    } elseif (stripos($error_output, 'Connection refused') !== false || stripos($error_output, 'Can not connect') !== false) {
                                        $message = '❌ Koneksi database gagal! Cek database server.';
                                    } else {
                                        $message = '❌ Error: ' . substr($error_output, 0, 150);
                                    }
                                    $message_type = 'error';
                                    
                                    // Log error for debugging
                                    error_log('Upload processing error (Return code: ' . $return_var . '): ' . $error_output);
                                }
                            }
                        }
                    }
                }
            } else {
                $message = '❌ Gagal upload file! Cek folder permissions.';
                $message_type = 'error';
            }
        }
    }
}

// Get recent uploads
$recent_uploads = [];
$recent_query = "
    SELECT pl.*, c.nama_cabang, c.kode_cabang, 
           (SELECT COUNT(*) FROM inventory_data WHERE periode_id = pl.id) as total_items
    FROM periode_laporan pl
    JOIN cabang c ON pl.cabang_id = c.id
    ORDER BY pl.upload_date DESC
    LIMIT 10
";
$recent_uploads = $conn->query($recent_query)->fetch_all(MYSQLI_ASSOC);

// Set page title and navbar info
$page_title = 'Upload Data - LPP Dashboard';
$navbar_title = '📤 Upload Data LPP';

// Include header dengan navbar dan menu-tabs
if (!defined('LPP_PARTIAL')) {
    require_once __DIR__ . '/includes/header.php';
}
?>
        
        <!-- Alert Messages -->
        <?php if ($message): ?>
            <div class="alert alert-<?= $message_type ?>">
                <?= nl2br(htmlspecialchars($message)) ?>
            </div>
        <?php endif; ?>
        
        <!-- Instructions -->
        <div class="instructions">
            <h4>📋 Petunjuk Upload:</h4>
            <ul>
                <li>File harus berformat <strong>.xlsx</strong> (Excel 2007+)</li>
                <li>Format file harus sesuai dengan template LPP standar</li>
                <li>Pilih cabang dan periode sebelum upload</li>
                <li>File akan otomatis diproses dan data masuk ke database</li>
            </ul>
        </div>
        
        <!-- Upload Form -->
        <div class="upload-card">
            <h2>📂 Upload File Excel</h2>
            
            <form method="POST" enctype="multipart/form-data" id="uploadForm">
                <div class="form-group">
                    <label for="cabang_id">Pilih Cabang *</label>
                    <select name="cabang_id" id="cabang_id" required>
                        <option value="">-- Pilih Cabang --</option>
                        <?php foreach($cabang_list as $cabang): ?>
                            <option value="<?= $cabang['id'] ?>">
                                <?= htmlspecialchars($cabang['nama_cabang']) ?> (<?= htmlspecialchars($cabang['kode_cabang']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="periode_start">Periode Mulai *</label>
                        <input type="date" name="periode_start" id="periode_start" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="periode_end">Periode Selesai *</label>
                        <input type="date" name="periode_end" id="periode_end" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="bopbtk_periode">Status BOPBTK *</label>
                        <select name="bopbtk_periode" id="bopbtk_periode" required>
                            <option value="">-- Pilih Status --</option>
                            <option value="Sebelum BOPBTK">Sebelum BOPBTK</option>
                            <option value="Sesudah BOPBTK">Sesudah BOPBTK</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>File Excel *</label>
                    <div class="file-upload-area" id="fileUploadArea">
                        <div class="upload-icon">📁</div>
                        <p><strong>Klik untuk memilih file</strong> atau drag & drop</p>
                        <p style="color: #999; font-size: 0.9rem; margin-top: 0.5rem;">Format: .xlsx, Max: 10MB</p>
                        <input type="file" name="excel_file" id="excel_file" accept=".xlsx" required style="display: none;">
                        <p id="fileName" style="margin-top: 1rem; color: #667eea; font-weight: 600;"></p>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary" id="submitBtn">
                    🚀 Upload & Process
                </button>
            </form>
        </div>
        
        <!-- Recent Uploads -->
        <div class="recent-uploads">
            <h3>📜 Upload Terakhir</h3>
            
            <?php if (empty($recent_uploads)): ?>
                <p style="text-align: center; color: #999; padding: 2rem;">Belum ada data yang diupload</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Cabang</th>
                            <th>Periode</th>
                            <th>Status BOPBTK</th>
                            <th>Total Items</th>
                            <th>Upload Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($recent_uploads as $upload): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($upload['nama_cabang']) ?></strong>
                                    <br><small style="color: #999;"><?= htmlspecialchars($upload['kode_cabang']) ?></small>
                                </td>
                                <td>
                                    <?= formatTanggal($upload['periode_start']) ?> - 
                                    <?= formatTanggal($upload['periode_end']) ?>
                                </td>
                                <td>
                                    <span class="badge" style="background: <?= strpos($upload['bopbtk_periode'], 'Sebelum') !== false ? '#3b82f6' : '#8b5cf6' ?>; color: white; padding: 0.4rem 0.8rem; border-radius: 4px; font-size: 0.85rem;">
                                        <?= htmlspecialchars($upload['bopbtk_periode']) ?>
                                    </span>
                                </td>
                                <td><?= number_format($upload['total_items']) ?> items</td>
                                <td><?= date('d M Y H:i', strtotime($upload['upload_date'])) ?></td>
                                <td>
                                    <span class="badge badge-success">
                                        <?= ucfirst($upload['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-delete" onclick="deleteUpload(<?= $upload['id'] ?>, '<?= htmlspecialchars(addslashes($upload['nama_cabang'])) ?>')">
                                        🗑️ Hapus
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
<script type="module" src="assets/js/upload/app.js"></script>
<?php if (!defined('LPP_PARTIAL')) { require_once __DIR__ . '/includes/footer.php'; } ?>