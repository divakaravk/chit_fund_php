<?php
// GET /companies/get_company.php          → own company (by X-Company-Id header)
// GET /companies/get_company.php?id=xxx          → by UUID
// GET /companies/get_company.php?company_code=xx → by code (used during login)
require_once __DIR__ . '/../config/common.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    http_response_code(405); exit();
}

$cols = "id, company_name, company_code, owner_name, email, phone, address, plan, status, trial_ends_at, created_at";

try {
    if (!empty($_GET['company_code'])) {
        // Login flow — lookup by company_code
        $stmt = $pdo->prepare("SELECT $cols FROM companies WHERE company_code = ?");
        $stmt->execute([trim($_GET['company_code'])]);
    } elseif (!empty($_GET['id'])) {
        // Explicit UUID lookup
        $stmt = $pdo->prepare("SELECT $cols FROM companies WHERE id = ?");
        $stmt->execute([trim($_GET['id'])]);
    } else {
        // Default — own company from auth header
        $stmt = $pdo->prepare("SELECT $cols FROM companies WHERE id = ?");
        $stmt->execute([$companyId]);
    }

    $row = $stmt->fetch();
    if (!$row) {
        echo json_encode(['success' => false, 'message' => 'Company not found.']);
        http_response_code(404); exit();
    }
    echo json_encode(['success' => true, 'data' => $row]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    http_response_code(500);
}
