<?php
/**
 * API Entry Point — php_dashboard/api/api.php
 * Routing semua request inventory ke controller yang sesuai
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/Router.php';
require_once __DIR__ . '/controllers/MasterDataController.php';
require_once __DIR__ . '/controllers/InventoryController.php';

// ── Auth check ─────────────────────────────────────────────────────
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized', 'message' => 'Please login first']);
    exit;
}

// ── DB Connection ──────────────────────────────────────────────────
$conn = getDbConnection();

// ── Controllers ────────────────────────────────────────────────────
$masterCtrl    = new MasterDataController($conn);
$inventoryCtrl = new InventoryController($conn);

// ── Router ─────────────────────────────────────────────────────────
$router = new Router();

$router->get('getMasterData', fn() => $masterCtrl->getMasterData());
$router->post('getData',      fn() => $inventoryCtrl->getData());

$router->dispatch();
