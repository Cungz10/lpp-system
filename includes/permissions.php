<?php
/**
 * ROLE-BASED ACCESS CONTROL (RBAC) SYSTEM
 * File: php_dashboard/includes/permissions.php
 * 
 * Sistem untuk manage permissions per role
 * Include file ini jika ingin cek permission secara granular
 */

/**
 * Define permissions untuk setiap role
 * format: 'action' => ['admin', 'user', 'viewer']
 */
$permissions = [
    // Dashboard & View
    'view_dashboard' => ['admin', 'user', 'viewer'],
    'view_analisis' => ['admin', 'user', 'viewer'],
    'view_comparison' => ['admin', 'user', 'viewer'],
    'view_detail_advanced' => ['admin', 'user', 'viewer'],
    
    // Data Management
    'upload_data' => ['admin', 'user'],
    'export_data' => ['admin', 'user'],
    'manage_kategori' => ['admin', 'user'],
    
    // Administration
    'manage_cabang' => ['admin'],
    'manage_users' => ['admin'],
    'manage_settings' => ['admin'],
    'view_activity_log' => ['admin', 'user'],
    'view_user_activity' => ['admin'],
];

/**
 * Check if current user has permission untuk action tertentu
 * @param string $action
 * @param array|null $user
 * @return bool
 */
function hasPermission($action, $user = null) {
    global $permissions;
    
    if ($user === null) {
        $user = getCurrentUser();
    }
    
    if (!$user) {
        return false;
    }
    
    if (!isset($permissions[$action])) {
        return false;
    }
    
    return in_array($user['role'], $permissions[$action]);
}

/**
 * Require permission (redirect if denied)
 * @param string $action
 */
function requirePermission($action) {
    if (!hasPermission($action)) {
        http_response_code(403);
        $reason = urlencode("Anda tidak memiliki izin untuk action: $action");
        header("Location: 403.php?reason=$reason");
        exit;
    }
}

/**
 * Get all permissions untuk current user
 * @param array|null $user
 * @return array
 */
function getUserPermissions($user = null) {
    global $permissions;
    
    if ($user === null) {
        $user = getCurrentUser();
    }
    
    if (!$user) {
        return [];
    }
    
    $user_permissions = [];
    foreach ($permissions as $action => $roles) {
        if (in_array($user['role'], $roles)) {
            $user_permissions[] = $action;
        }
    }
    
    return $user_permissions;
}

/**
 * Get role capabilities (what a role can do)
 * @param string $role
 * @return array
 */
function getRoleCapabilities($role) {
    global $permissions;
    
    $capabilities = [];
    foreach ($permissions as $action => $roles) {
        if (in_array($role, $roles)) {
            $capabilities[] = $action;
        }
    }
    
    return $capabilities;
}

/**
 * Get friendly display name untuk role
 * @param string $role
 * @return string
 */
function getRoleDisplayName($role) {
    $role_names = [
        'admin' => 'Administrator',
        'user' => 'Standard User',
        'viewer' => 'Viewer (Read-only)',
    ];
    
    return $role_names[$role] ?? ucfirst($role);
}

/**
 * Get role description
 * @param string $role
 * @return string
 */
function getRoleDescription($role) {
    $descriptions = [
        'admin' => 'Full access ke semua features dan user management',
        'user' => 'Bisa upload data dan akses analisis, tapi tidak bisa manage user',
        'viewer' => 'Read-only access ke dashboard dan analisis saja',
    ];
    
    return $descriptions[$role] ?? '';
}

/**
 * Get available roles
 * @return array
 */
function getAvailableRoles() {
    return ['admin', 'user', 'viewer'];
}

/**
 * Get role color badge (untuk UI)
 * @param string $role
 * @return string (CSS class)
 */
function getRoleColorClass($role) {
    $colors = [
        'admin' => 'role-admin',
        'user' => 'role-user',
        'viewer' => 'role-viewer',
    ];
    
    return $colors[$role] ?? '';
}

?>
