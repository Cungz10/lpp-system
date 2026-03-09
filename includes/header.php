<?php
/**
 * Header dengan Sidebar Navigation
 * Di-include di semua halaman dashboard
 */

// Require login
require_once __DIR__ . '/config.php';
requireLogin();

// Determine current page
$current_page = basename($_SERVER['PHP_SELF']);
$selected_cabang = isset($_GET['cabang']) ? (int)$_GET['cabang'] : 0;
$current_user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? $page_title : 'LPP Dashboard' ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
</head>
<body>
    <!-- Sidebar Navigation -->
    <nav class="sidebar">
        <div class="sidebar-brand">
            <div class="brand-icon"><i class="fa-solid fa-chart-pie"></i></div>
            <div class="brand-text">
                <span class="brand-name">LPP System</span>
                <span class="brand-sub">Inventory Dashboard</span>
            </div>
        </div>

        <div class="sidebar-menu">
            <div class="menu-label">MENU UTAMA</div>
            <div class="menu-item <?= $current_page == 'index.php' ? 'active' : '' ?>">
                <a href="#dashboard" data-title="Dashboard" data-page="dashboard" onclick="loadPage('dashboard')">
                    <span class="menu-icon"><i class="fa-solid fa-house"></i></span>
                    <span class="menu-text">Dashboard</span>
                </a>
            </div>
            <div class="menu-item <?= $current_page == 'analisis.php' ? 'active' : '' ?>">
                <a href="#analisis" data-title="Analisis" data-page="analisis" onclick="loadPage('analisis')">
                    <span class="menu-icon"><i class="fa-solid fa-chart-line"></i></span>
                    <span class="menu-text">Analisis</span>
                </a>
            </div>
            <div class="menu-item <?= $current_page == 'comparison.php' ? 'active' : '' ?>">
                <a href="#comparison" data-title="Comparison" data-page="comparison" onclick="loadPage('comparison')">
                    <span class="menu-icon"><i class="fa-solid fa-code-compare"></i></span>
                    <span class="menu-text">Comparison</span>
                </a>
            </div>
            <div class="menu-item <?= $current_page == 'HPP.php' ? 'active' : '' ?>">
                <a href="HPP.php<?= $selected_cabang ? '?cabang=' . $selected_cabang : '' ?>" data-title="Harga Pokok Penjualan (HPP)">
                    <span class="menu-icon"><i class="fa-solid fa-file-invoice-dollar"></i></span>
                    <span class="menu-text">HPP</span>
                </a>
            </div>

            <div class="menu-label">MANAJEMEN</div>
            <div class="menu-item <?= $current_page == 'upload.php' ? 'active' : '' ?>">
                <a href="#upload" data-title="Upload Data" data-page="upload" onclick="loadPage('upload')">
                    <span class="menu-icon"><i class="fa-solid fa-cloud-arrow-up"></i></span>
                    <span class="menu-text">Upload Data</span>
                </a>
            </div>
            <div class="menu-item <?= $current_page == 'cabang.php' ? 'active' : '' ?>">
                <a href="#cabang" data-title="Kelola Cabang" data-page="cabang" onclick="loadPage('cabang')">
                    <span class="menu-icon"><i class="fa-solid fa-building"></i></span>
                    <span class="menu-text">Kelola Cabang</span>
                </a>
            </div>
            <?php if (hasRole('admin')): ?>
            <div class="menu-item <?= $current_page == 'manage-users.php' ? 'active' : '' ?>">
                <a href="#manage-users" data-title="Kelola Pengguna" data-page="manage-users" onclick="loadPage('manage-users')">
                    <span class="menu-icon"><i class="fa-solid fa-users"></i></span>
                    <span class="menu-text">Kelola Pengguna</span>
                </a>
            </div>
            <?php endif; ?>
        </div>

        <div class="sidebar-footer">
            <div class="sidebar-footer-content">
                <div class="sidebar-footer-version">v2.1.7</div>
                <div class="sidebar-footer-copyright">&copy; 2026 LPP System &mdash; Developed by Rendra</div>
            </div>
        </div>
    </nav>

    <!-- Main Content Wrapper -->
    <div class="main-wrapper">
        <!-- Top Bar -->
        <div class="topbar">
            <button class="sidebar-toggle" id="sidebarToggle">
                <span></span>
                <span></span>
                <span></span>
            </button>
            <div class="topbar-title">
                <h1><?= isset($page_title) ? $page_title : 'Dashboard' ?></h1>
            </div>
            <div class="topbar-right">
                <span class="topbar-date"><?= date('d M Y') ?></span>

                <!-- User Menu -->
                <div class="user-menu">
                    <button class="user-menu-toggle" id="userMenuToggle">
                        <span class="user-avatar"><i class="fa-solid fa-user"></i></span>
                        <span class="user-name"><?= safe($current_user['full_name'] ?? $current_user['username']) ?></span>
                        <span class="dropdown-arrow"><i class="fa-solid fa-chevron-down"></i></span>
                    </button>
                    <div class="user-menu-dropdown" id="userMenuDropdown">
                        <div class="user-menu-header">
                            <p class="user-info-name"><?= safe($current_user['full_name'] ?? $current_user['username']) ?></p>
                            <p class="user-info-role"><?= ucfirst($current_user['role']) ?></p>
                        </div>
                        <div class="user-menu-divider"></div>
                        <a href="profile.php" class="user-menu-item">
                            <span class="menu-icon"><i class="fa-solid fa-user-gear"></i></span>
                            <span>Profil Akun</span>
                        </a>
                        <a href="change-password.php" class="user-menu-item">
                            <span class="menu-icon"><i class="fa-solid fa-key"></i></span>
                            <span>Ubah Password</span>
                        </a>
                        <a href="#" class="user-menu-item" id="openAppTour">
                            <span class="menu-icon"><i class="fa-regular fa-compass"></i></span>
                            <span>Panduan Aplikasi</span>
                        </a>
                        <div class="user-menu-divider"></div>
                        <a href="logout.php" class="user-menu-item logout">
                            <span class="menu-icon"><i class="fa-solid fa-right-from-bracket"></i></span>
                            <span>Logout</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Page Content -->
        <div class="main-content">
