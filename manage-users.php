<?php
require_once __DIR__ . '/includes/config.php';

// Require login and role check
requireRole('admin');

$conn = getDbConnection();
$message = '';
$error = '';

// Handle user add/edit/delete actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_user'])) {
        $data = [
            'username' => $_POST['username'] ?? '',
            'email' => $_POST['email'] ?? '',
            'password' => $_POST['password'] ?? '',
            'full_name' => $_POST['full_name'] ?? '',
            'role' => $_POST['role'] ?? 'user'
        ];
        
        $register_result = registerUser($data, $conn);
        
        if ($register_result['success']) {
            $message = 'User berhasil ditambahkan';
        } else {
            $error = $register_result['message'];
        }
    } elseif (isset($_POST['toggle_user'])) {
        $user_id = (int)$_POST['user_id'];
        $is_active = (int)$_POST['is_active'];
        
        $update_query = "UPDATE users SET is_active = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param('ii', $is_active, $user_id);
        
        if ($update_stmt->execute()) {
            $message = 'Status user berhasil diperbarui';
        } else {
            $error = 'Gagal memperbarui status user';
        }
    } elseif (isset($_POST['delete_user'])) {
        $user_id = (int)$_POST['user_id'];
        
        if ($user_id === (int)$_SESSION['user_id']) {
            $error = 'Anda tidak dapat menghapus akun sendiri';
        } else {
            $delete_query = "DELETE FROM users WHERE id = ?";
            $delete_stmt = $conn->prepare($delete_query);
            $delete_stmt->bind_param('i', $user_id);
            
            if ($delete_stmt->execute()) {
                $message = 'User berhasil dihapus';
            } else {
                $error = 'Gagal menghapus user';
            }
        }
    }
}

// Get all users
$users_query = "SELECT id, username, email, full_name, role, is_active, last_login, created_at FROM users ORDER BY created_at DESC";
$users_result = $conn->query($users_query);
$users = $users_result->fetch_all(MYSQLI_ASSOC);

$page_title = 'Kelola Pengguna - LPP System';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background: white;
            border-radius: 12px;
            padding: 30px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 15px;
        }
        
        .modal-header h3 {
            margin: 0;
            font-size: 18px;
        }
        
        .modal-close {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #999;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-active {
            background: #d4edda;
            color: #155724;
        }
        
        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }
        
        .role-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .role-admin {
            background: #cce5ff;
            color: #004085;
        }
        
        .role-user {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .role-viewer {
            background: #e2e3e5;
            color: #383d41;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        
        .btn-small {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .btn-toggle {
            background: #17a2b8;
            color: white;
        }
        
        .btn-toggle:hover {
            background: #138496;
        }
        
        .btn-delete {
            background: #dc3545;
            color: white;
        }
        
        .btn-delete:hover {
            background: #c82333;
        }
        
        .form-group {
            margin-bottom: 16px;
        }
        
        .form-label {
            display: block;
            font-size: 13px;
            color: #333;
            margin-bottom: 6px;
            font-weight: 600;
        }
        
        .form-control {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            font-size: 14px;
            font-family: inherit;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .btn-primary {
            width: 100%;
            padding: 10px 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 10px;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.2);
        }
        
        .btn-secondary {
            width: 100%;
            padding: 10px 14px;
            background: #f0f0f0;
            color: #333;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }
        
        .btn-secondary:hover {
            background: #e0e0e0;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 16px;
            margin-top: 24px;
            margin-bottom: 24px;
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            text-align: center;
        }
        
        .stat-value {
            font-size: 28px;
            font-weight: 700;
            color: #667eea;
        }
        
        .stat-label {
            font-size: 12px;
            color: #999;
            margin-top: 4px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
    </style>
</head>
<body>
    <!-- Include Header -->
    <?php include __DIR__ . '/includes/header.php'; ?>

    <div class="main-content">
        <div class="content-header">
            <div class="page-title">
                <h2>👥 Kelola Pengguna</h2>
                <p>Tambah, edit, atau hapus akun pengguna sistem</p>
            </div>
            <button id="btnAddUser" style="padding: 10px 16px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 6px; font-weight: 600; cursor: pointer;">
                ➕ Tambah Pengguna Baru
            </button>
        </div>

        <div class="content-body">
            <!-- Alerts -->
            <?php if ($message): ?>
                <div style="padding: 14px 16px; background: #efe; color: #3c3; border-radius: 8px; border: 1px solid #cfc; margin-bottom: 20px; font-weight: 500;">
                    ✓ <?= safe($message) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div style="padding: 14px 16px; background: #fee; color: #c33; border-radius: 8px; border: 1px solid #fcc; margin-bottom: 20px; font-weight: 500;">
                    <i class="fa-solid fa-triangle-exclamation"></i> <?= safe($error) ?>
                </div>
            <?php endif; ?>

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value"><?= count($users) ?></div>
                    <div class="stat-label">Total Pengguna</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?= count(array_filter($users, fn($u) => $u['role'] === 'admin')) ?></div>
                    <div class="stat-label">Admin</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?= count(array_filter($users, fn($u) => $u['is_active'])) ?></div>
                    <div class="stat-label">Aktif</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?= count(array_filter($users, fn($u) => !$u['is_active'])) ?></div>
                    <div class="stat-label">Nonaktif</div>
                </div>
            </div>

            <!-- Users Table -->
            <div style="background: white; border-radius: 12px; padding: 24px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #f5f5f5; border-bottom: 2px solid #e0e0e0;">
                            <th style="padding: 12px; text-align: left; font-size: 13px; color: #666; font-weight: 600;">Username</th>
                            <th style="padding: 12px; text-align: left; font-size: 13px; color: #666; font-weight: 600;">Email</th>
                            <th style="padding: 12px; text-align: left; font-size: 13px; color: #666; font-weight: 600;">Nama Lengkap</th>
                            <th style="padding: 12px; text-align: left; font-size: 13px; color: #666; font-weight: 600;">Role</th>
                            <th style="padding: 12px; text-align: left; font-size: 13px; color: #666; font-weight: 600;">Status</th>
                            <th style="padding: 12px; text-align: left; font-size: 13px; color: #666; font-weight: 600;">Login Terakhir</th>
                            <th style="padding: 12px; text-align: center; font-size: 13px; color: #666; font-weight: 600;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr style="border-bottom: 1px solid #e0e0e0;">
                                <td style="padding: 12px; font-size: 14px; color: #333; font-weight: 600;">
                                    <?= safe($user['username']) ?>
                                </td>
                                <td style="padding: 12px; font-size: 14px; color: #666;">
                                    <?= safe($user['email']) ?>
                                </td>
                                <td style="padding: 12px; font-size: 14px; color: #666;">
                                    <?= safe($user['full_name']) ?>
                                </td>
                                <td style="padding: 12px; font-size: 14px;">
                                    <span class="role-badge role-<?= $user['role'] ?>">
                                        <?= ucfirst($user['role']) ?>
                                    </span>
                                </td>
                                <td style="padding: 12px; font-size: 14px;">
                                    <span class="status-badge <?= $user['is_active'] ? 'status-active' : 'status-inactive' ?>">
                                        <?= $user['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                                    </span>
                                </td>
                                <td style="padding: 12px; font-size: 14px; color: #666;">
                                    <?= $user['last_login'] ? formatTanggal($user['last_login']) : '-' ?>
                                </td>
                                <td style="padding: 12px; text-align: center;">
                                    <div class="action-buttons">
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                            <input type="hidden" name="is_active" value="<?= $user['is_active'] ? 0 : 1 ?>">
                                            <button type="submit" name="toggle_user" class="btn-small btn-toggle">
                                                <?= $user['is_active'] ? '🔒' : '🔓' ?>
                                            </button>
                                        </form>
                                        
                                        <?php if ($user['id'] !== (int)$_SESSION['user_id']): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                <button type="submit" name="delete_user" class="btn-small btn-delete" onclick="return confirm('Yakin ingin menghapus user ini?');">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add User Modal -->
    <div id="addUserModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Tambah Pengguna Baru</h3>
                <button class="modal-close" onclick="closeAddUserModal()">✕</button>
            </div>

            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" required placeholder="Minimal 4 karakter">
                </div>

                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" required placeholder="Email yang valid">
                </div>

                <div class="form-group">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="full_name" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required placeholder="Minimal 6 karakter">
                </div>

                <div class="form-group">
                    <label class="form-label">Role</label>
                    <select name="role" class="form-control" required>
                        <option value="user">User</option>
                        <option value="viewer">Viewer</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>

                <button type="submit" name="add_user" class="btn-primary">
                    ➕ Tambah Pengguna
                </button>
                <button type="button" onclick="closeAddUserModal()" class="btn-secondary">
                    Batal
                </button>
            </form>
        </div>
    </div>

    <script type="module" src="assets/js/manage-users/app.js"></script>
    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
