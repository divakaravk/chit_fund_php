<?php
// POST /users/add_user.php
require_once __DIR__ . '/../config/common.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
if (!in_array($userRole, ['admin','super_admin'])) { echo json_encode(['success'=>false,'message'=>'Unauthorized.']); http_response_code(403); exit(); }

$data         = json_decode(file_get_contents("php://input"), true);
$full_name    = trim($data['full_name']    ?? '');
$phone_number = trim($data['phone_number'] ?? '');
$role         = trim($data['role']         ?? '');
$address      = isset($data['address']) ? json_encode($data['address']) : null;

if (empty($full_name) || empty($phone_number) || empty($role)) {
    echo json_encode(['success'=>false,'message'=>'Missing fields: full_name, phone_number, role.']);
    http_response_code(400); exit();
}

try {
    $check = $pdo->prepare("SELECT id FROM users WHERE company_id=? AND phone_number=?");
    $check->execute([$companyId, $phone_number]);
    if ($check->rowCount() > 0) { echo json_encode(['success'=>false,'message'=>'Phone already registered in this company.']); http_response_code(409); exit(); }

    $stmt = $pdo->prepare("INSERT INTO users (id, company_id, full_name, phone_number, address, role, status, created_at, updated_at)
                           VALUES (UUID(), ?, ?, ?, ?, ?, 'active', NOW(), NOW())");
    $stmt->execute([$companyId, $full_name, $phone_number, $address, $role]);

    $newId = $pdo->query("SELECT id FROM users WHERE company_id=" . $pdo->quote($companyId) . " AND phone_number=" . $pdo->quote($phone_number))->fetchColumn();
    logAudit($pdo, $companyId, $userId, 'create_user', 'users', $newId, null, ['full_name'=>$full_name,'role'=>$role]);
    echo json_encode(['success'=>true,'message'=>'User created.','id'=>$newId]);
    http_response_code(201);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
