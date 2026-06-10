<?php
// GET /users/get_user.php                              → all users of company
// GET /users/get_user.php?id=xxx                       → single user by UUID
// GET /users/get_user.php?phone_number=xxx             → by phone (login flow)
// GET /users/get_user.php?company_id=xxx&phone_number  → login lookup (no auth)
require_once __DIR__ . '/../config/common.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    http_response_code(405); exit();
}

$cols = "id, company_id, full_name, phone_number, address, role, status, created_at";

$id          = trim($_GET['id']           ?? '');
$phoneFilter = trim($_GET['phone_number'] ?? '');
// During login, company_id may come as query param instead of header
$filterCompanyId = !empty($_GET['company_id']) ? trim($_GET['company_id']) : $companyId;

try {
    if (!empty($id)) {
        // Single user by UUID
        $stmt = $pdo->prepare("SELECT $cols FROM users WHERE id = ? AND company_id = ?");
        $stmt->execute([$id, $companyId]);
        $row = $stmt->fetch();
        if (!$row) {
            echo json_encode(['success' => false, 'message' => 'User not found.']);
            http_response_code(404); exit();
        }
        echo json_encode(['success' => true, 'data' => $row]);

    } elseif (!empty($phoneFilter)) {
        // Login flow — lookup by phone_number inside a company
        $stmt = $pdo->prepare("SELECT $cols FROM users WHERE company_id = ? AND phone_number = ?");
        $stmt->execute([$filterCompanyId, $phoneFilter]);
        $row = $stmt->fetch();
        if (!$row) {
            echo json_encode(['success' => false, 'message' => 'User not found.']);
            http_response_code(404); exit();
        }
        echo json_encode(['success' => true, 'data' => $row]);

    } else {
        // All users for this company
        $stmt = $pdo->prepare("SELECT $cols FROM users WHERE company_id = ? ORDER BY created_at DESC");
        $stmt->execute([$companyId]);
        $rows = $stmt->fetchAll();
        echo json_encode(['success' => true, 'data' => $rows, 'count' => count($rows)]);
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    http_response_code(500);
}
