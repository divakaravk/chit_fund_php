<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS, PUT, DELETE, PATCH");
header("Access-Control-Allow-Headers: Content-Type, X-User-Id, X-User-Role, X-Company-Id, Authorization");
header("Access-Control-Max-Age: 3600");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

require_once __DIR__ . '/db_connect.php';

$userId    = $_SERVER['HTTP_X_USER_ID']    ?? '';
$userRole  = $_SERVER['HTTP_X_USER_ROLE']  ?? '';
$companyId = $_SERVER['HTTP_X_COMPANY_ID'] ?? '';

// Routes that never need auth headers
$script = basename($_SERVER['SCRIPT_NAME']);
$noAuthRoutes = ['register_company.php', 'login.php', 'get_company.php'];

// get_user.php: allow without auth only when used for login
// (phone_number present as query param = login lookup)
$isLoginUserLookup = ($script === 'get_user.php' && !empty($_GET['phone_number']));

if (!in_array($script, $noAuthRoutes) && !$isLoginUserLookup) {
    if (empty($userId) || empty($userRole) || empty($companyId)) {
        echo json_encode(['success' => false, 'message' => 'Authentication headers missing.']);
        http_response_code(401); exit();
    }
}

function logAudit($pdo, $companyId, $actorUserId, $action, $entityType, $entityId, $oldVal = null, $newVal = null) {
    try {
        $stmt = $pdo->prepare("INSERT INTO audit_logs (id, company_id, actor_user_id, action, entity_type, entity_id, old_value, new_value, created_at)
                               VALUES (UUID(), ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$companyId, $actorUserId, $action, $entityType, $entityId,
            $oldVal ? json_encode($oldVal) : null,
            $newVal ? json_encode($newVal) : null]);
    } catch (PDOException $e) { error_log('audit failed: ' . $e->getMessage()); }
}
