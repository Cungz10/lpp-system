<?php
/**
 * ============================================
 * LPP Dashboard - Configuration & Utilities
 * Version 2.0 (Optimized)
 * ============================================
 */

// ========== SESSION CONFIGURATION ==========
if (session_status() === PHP_SESSION_NONE) {
    // Session timeout configuration
    $session_lifetime = 7200; // 2 hours
    ini_set('session.gc_maxlifetime', $session_lifetime);
    
    // Auto-detect HTTPS (true only if actually using HTTPS)
    $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || 
                (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    
    session_set_cookie_params([
        'lifetime' => $session_lifetime,
        'path' => '/',
        'secure' => $is_https,  // Only true when actually using HTTPS
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

define('SESSION_TIMEOUT', 7200); // 2 hours in seconds (login timeout)
define('INACTIVITY_TIMEOUT', 1800); // 30 minutes in seconds (inactivity logout)
define('SESSION_REFRESH', 60);  // Refresh activity timestamp every 1 minute

// ========== DATABASE CONFIGURATION ==========
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'lpp_system');
define('DB_CHARSET', 'utf8mb4');

// Enable error reporting (set to false in production)
define('DEBUG_MODE', false);

// ========== AUTO-LOAD PERMISSIONS ==========
// Load permission system jika ada require untuk permissions
if (file_exists(__DIR__ . '/permissions.php')) {
    include_once __DIR__ . '/permissions.php';
}

// ========== DATABASE CONNECTION ==========
/**
 * Get database connection with optimized settings
 * @return mysqli
 */
function getDbConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        http_response_code(503);
        die(DEBUG_MODE ? "Database Error: " . $conn->connect_error : "Database connection failed");
    }
    
    // Set charset for better performance and security
    $conn->set_charset(DB_CHARSET);
    
    // Enable autocommit for transaction consistency
    $conn->autocommit(true);
    
    return $conn;
}

// ========== FORMATTING UTILITIES ==========

/**
 * Format number as Indonesian Rupiah
 * @param float|int $angka
 * @return string
 */
function formatRupiah($angka) {
    if ($angka === null || $angka === '' || !is_numeric($angka)) return 'Rp 0';
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

/**
 * Format number with decimal places
 * @param float $angka
 * @param int $decimals
 * @return string
 */
function formatNumber($angka, $decimals = 2) {
    if ($angka === null || $angka === '' || !is_numeric($angka)) return '0';
    return number_format((float)$angka, $decimals, ',', '.');
}

/**
 * Format date to Indonesian format
 * @param string $date
 * @return string
 */
function formatTanggal($date) {
    if (!$date) return '-';
    
    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Ags',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
    ];
    
    $d = date('d', strtotime($date));
    $m = $bulan[(int)date('m', strtotime($date))];
    $y = date('Y', strtotime($date));
    
    return "$d $m $y";
}

/**
 * Format date range in Indonesian format
 * @param string $start_date
 * @param string $end_date
 * @return string
 */
function formatDateRange($start_date, $end_date) {
    return formatTanggal($start_date) . ' - ' . formatTanggal($end_date);
}

/**
 * Truncate text with ellipsis
 * @param string $text
 * @param int $length
 * @return string
 */
function truncateText($text, $length = 50) {
    if (strlen($text) <= $length) return $text;
    return substr($text, 0, $length) . '...';
}

/**
 * Safe JSON encode
 * @param mixed $data
 * @return string
 */
function safeJsonEncode($data) {
    return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

// ========== SECURITY & VALIDATION ==========

/**
 * Validate numeric input
 * @param mixed $value
 * @return bool
 */
function isValidNumber($value) {
    return is_numeric($value) && !empty($value);
}

/**
 * Validate date format
 * @param string $date
 * @param string $format
 * @return bool
 */
function isValidDate($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

/**
 * Safe HTML output
 * @param string $text
 * @return string
 */
function safe($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

// ========== AUTHENTICATION & USER MANAGEMENT ==========

/**
 * Login user with username and password
 * @param string $username
 * @param string $password
 * @param mysqli $conn
 * @return array
 */
function loginUser($username, $password, $conn) {
    $result = ['success' => false, 'message' => '', 'user' => null];
    
    // Validate input
    if (empty($username) || empty($password)) {
        $result['message'] = 'Username dan password harus diisi';
        return $result;
    }
    
    try {
        // Get user by username
        $query = "SELECT id, username, email, password_hash, full_name, role, is_active, last_login
                  FROM users WHERE username = ? AND is_active = 1";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $user_result = $stmt->get_result();
        
        if ($user_result->num_rows !== 1) {
            $result['message'] = 'Username atau password salah';
            logActivity(null, 'LOGIN_FAILED', "Failed login attempt - username: $username", $conn);
            return $result;
        }
        
        $user = $user_result->fetch_assoc();
        
        // Verify password
        if (!password_verify($password, $user['password_hash'])) {
            $result['message'] = 'Username atau password salah';
            logActivity($user['id'], 'LOGIN_FAILED', 'Invalid password', $conn);
            return $result;
        }
        
        // Detect first login before updating timestamp
        $is_first_login = empty($user['last_login']);

        // Update last login
        $update_query = "UPDATE users SET last_login = NOW() WHERE id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param('i', $user['id']);
        $update_stmt->execute();
        
        // Set session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['login_time'] = time();
        $_SESSION['last_activity'] = time();
        $_SESSION['show_onboarding'] = $is_first_login;
        
        // Log activity
        logActivity($user['id'], 'LOGIN_SUCCESS', 'User logged in', $conn);
        
        $result['success'] = true;
        $result['message'] = 'Login berhasil';
        $result['user'] = [
            'id' => $user['id'],
            'username' => $user['username'],
            'full_name' => $user['full_name'],
            'role' => $user['role']
        ];
        
        return $result;
    } catch (Exception $e) {
        $result['message'] = DEBUG_MODE ? $e->getMessage() : 'Terjadi kesalahan saat login';
        return $result;
    }
}

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return !empty($_SESSION['user_id']);
}

/**
 * Get current logged in user ID
 * @return int|null
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current logged in user data
 * @return array|null
 */
function getCurrentUser() {
    if (!isLoggedIn()) return null;
    
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'] ?? '',
        'email' => $_SESSION['email'] ?? '',
        'full_name' => $_SESSION['full_name'] ?? '',
        'role' => $_SESSION['role'] ?? 'user'
    ];
}

/**
 * Check user permission/role
 * @param string $required_role
 * @return bool
 */
function hasRole($required_role) {
    if (!isLoggedIn()) return false;
    
    $user_role = $_SESSION['role'] ?? '';
    
    if ($required_role === 'admin') {
        return $user_role === 'admin';
    } elseif ($required_role === 'user') {
        return in_array($user_role, ['admin', 'user']);
    } elseif ($required_role === 'viewer') {
        return in_array($user_role, ['admin', 'user', 'viewer']);
    }
    
    return false;
}

/**
 * Require login - redirect to login if not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        session_destroy();
        header('Location: /lpp-system/php_dashboard/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
    
    $current_time = time();
    $login_time = $_SESSION['login_time'] ?? $current_time;
    $last_activity = $_SESSION['last_activity'] ?? $current_time;
    
    // Check session timeout (absolute logout after X hours from login)
    if ($current_time - $login_time > SESSION_TIMEOUT) {
        session_destroy();
        header('Location: /lpp-system/php_dashboard/login.php?expired=1&reason=session_timeout');
        exit;
    }
    
    // Check inactivity timeout (logout if idle for X minutes)
    if ($current_time - $last_activity > INACTIVITY_TIMEOUT) {
        session_destroy();
        header('Location: /lpp-system/php_dashboard/login.php?expired=1&reason=inactivity');
        exit;
    }
    
    // Update last activity timestamp (only if SESSION_REFRESH seconds have passed)
    if ($current_time - $last_activity > SESSION_REFRESH) {
        $_SESSION['last_activity'] = $current_time;
    }
}

/**
 * Require specific role
 * @param string $required_role
 */
function requireRole($required_role) {
    requireLogin();
    
    if (!hasRole($required_role)) {
        http_response_code(403);
        $reason = urlencode("Halaman ini hanya dapat diakses oleh: $required_role");
        header('Location: 403.php?reason=' . $reason);
        exit;
    }
}

/**
 * Logout user
 * @param mysqli $conn
 * @return bool
 */
function logoutUser($conn) {
    $user_id = getCurrentUserId();
    
    if ($user_id) {
        logActivity($user_id, 'LOGOUT', 'User logged out', $conn);
    }
    
    // Destroy session
    session_unset();
    session_destroy();
    
    return true;
}

/**
 * Log user activity
 * @param int|null $user_id
 * @param string $action
 * @param string $description
 * @param mysqli $conn
 */
function logActivity($user_id, $action, $description, $conn) {
    try {
        $ip_address = getClientIp();
        $user_agent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
        
        $query = "INSERT INTO user_activity_log (user_id, action, description, ip_address, user_agent) 
                  VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('issss', $user_id, $action, $description, $ip_address, $user_agent);
        $stmt->execute();
    } catch (Exception $e) {
        // Silently fail - logging should not break the app
    }
}

/**
 * Get client IP address
 * @return string
 */
function getClientIp() {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        $ip = $_SERVER['HTTP_CF_CONNECTING_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED'];
    } elseif (!empty($_SERVER['HTTP_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_FORWARDED_FOR'];
    } elseif (!empty($_SERVER['HTTP_FORWARDED'])) {
        $ip = $_SERVER['HTTP_FORWARDED'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }
    
    // Validate IP
    $ip = trim($ip);
    return filter_var($ip, FILTER_VALIDATE_IP) ?: '127.0.0.1';
}

/**
 * Hash password
 * @param string $password
 * @return string
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
}

/**
 * Register new user
 * @param array $data
 * @param mysqli $conn
 * @return array
 */
function registerUser($data, $conn) {
    $result = ['success' => false, 'message' => '', 'user_id' => null];
    
    // Validate input
    if (empty($data['username']) || empty($data['email']) || empty($data['password']) || empty($data['full_name'])) {
        $result['message'] = 'Semua field harus diisi';
        return $result;
    }
    
    if (strlen($data['password']) < 6) {
        $result['message'] = 'Password minimal 6 karakter';
        return $result;
    }
    
    if (strlen($data['username']) < 4) {
        $result['message'] = 'Username minimal 4 karakter';
        return $result;
    }
    
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $result['message'] = 'Email tidak valid';
        return $result;
    }
    
    try {
        // Check if username exists
        $check_query = "SELECT id FROM users WHERE username = ? OR email = ?";
        $check_stmt = $conn->prepare($check_query);
        $check_stmt->bind_param('ss', $data['username'], $data['email']);
        $check_stmt->execute();
        
        if ($check_stmt->get_result()->num_rows > 0) {
            $result['message'] = 'Username atau email sudah terdaftar';
            return $result;
        }
        
        // Hash password
        $password_hash = hashPassword($data['password']);
        $role = $data['role'] ?? 'user';
        $full_name = $data['full_name'];
        $username = $data['username'];
        $email = $data['email'];
        
        // Insert user
        $insert_query = "INSERT INTO users (username, email, password_hash, full_name, role, is_active) 
                         VALUES (?, ?, ?, ?, ?, 1)";
        $insert_stmt = $conn->prepare($insert_query);
        $insert_stmt->bind_param('sssss', $username, $email, $password_hash, $full_name, $role);
        
        if ($insert_stmt->execute()) {
            $result['success'] = true;
            $result['message'] = 'Pendaftaran berhasil';
            $result['user_id'] = $insert_stmt->insert_id;
        } else {
            $result['message'] = 'Gagal mendaftarkan user';
        }
        
        return $result;
    } catch (Exception $e) {
        $result['message'] = DEBUG_MODE ? $e->getMessage() : 'Terjadi kesalahan saat pendaftaran';
        return $result;
    }
}

/**
 * Update user profile
 * @param int $user_id
 * @param array $data
 * @param mysqli $conn
 * @return array
 */
function updateUserProfile($user_id, $data, $conn) {
    $result = ['success' => false, 'message' => ''];
    
    if (empty($data['full_name']) || empty($data['email'])) {
        $result['message'] = 'Nama lengkap dan email harus diisi';
        return $result;
    }
    
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $result['message'] = 'Email tidak valid';
        return $result;
    }
    
    try {
        // Check if email is already used by another user
        $check_query = "SELECT id FROM users WHERE email = ? AND id != ?";
        $check_stmt = $conn->prepare($check_query);
        $check_stmt->bind_param('si', $data['email'], $user_id);
        $check_stmt->execute();
        
        if ($check_stmt->get_result()->num_rows > 0) {
            $result['message'] = 'Email sudah digunakan oleh user lain';
            return $result;
        }
        
        $full_name = $data['full_name'];
        $email = $data['email'];
        
        $update_query = "UPDATE users SET full_name = ?, email = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param('ssi', $full_name, $email, $user_id);
        
        if ($update_stmt->execute()) {
            // Update session
            $_SESSION['full_name'] = $full_name;
            $_SESSION['email'] = $email;
            
            $result['success'] = true;
            $result['message'] = 'Profil berhasil diperbarui';
        } else {
            $result['message'] = 'Gagal memperbarui profil';
        }
        
        return $result;
    } catch (Exception $e) {
        $result['message'] = DEBUG_MODE ? $e->getMessage() : 'Terjadi kesalahan';
        return $result;
    }
}

/**
 * Change user password
 * @param int $user_id
 * @param string $old_password
 * @param string $new_password
 * @param mysqli $conn
 * @return array
 */
function changeUserPassword($user_id, $old_password, $new_password, $conn) {
    $result = ['success' => false, 'message' => ''];
    
    if (empty($old_password) || empty($new_password)) {
        $result['message'] = 'Password lama dan baru harus diisi';
        return $result;
    }
    
    if (strlen($new_password) < 6) {
        $result['message'] = 'Password baru minimal 6 karakter';
        return $result;
    }
    
    try {
        // Get current password hash
        $query = "SELECT password_hash FROM users WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $user_result = $stmt->get_result();
        
        if ($user_result->num_rows !== 1) {
            $result['message'] = 'User tidak ditemukan';
            return $result;
        }
        
        $user = $user_result->fetch_assoc();
        
        // Verify old password
        if (!password_verify($old_password, $user['password_hash'])) {
            $result['message'] = 'Password lama tidak sesuai';
            return $result;
        }
        
        // Hash new password
        $new_password_hash = hashPassword($new_password);
        
        // Update password
        $update_query = "UPDATE users SET password_hash = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param('si', $new_password_hash, $user_id);
        
        if ($update_stmt->execute()) {
            logActivity($user_id, 'PASSWORD_CHANGED', 'User changed their password', $conn);
            $result['success'] = true;
            $result['message'] = 'Password berhasil diubah';
        } else {
            $result['message'] = 'Gagal mengubah password';
        }
        
        return $result;
    } catch (Exception $e) {
        $result['message'] = DEBUG_MODE ? $e->getMessage() : 'Terjadi kesalahan';
        return $result;
    }
}

?>
