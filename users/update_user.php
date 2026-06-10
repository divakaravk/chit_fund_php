<?php
// PUT /users/update_user.php?id=xxx
require_once __DIR__ . '/../config/common.php';

if ($_SERVER['REQUEST_METHOD'] !== 'PUT') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
if (!in_array($userRole, ['admin','super_admin'])) { echo json_encode(['success'=>false,'message'=>'Unauthorized.']); http_response_code(403); exit(); }

$id           = trim($_GET['id'] ?? '');
$data         = json_decode(file_get_contents("php://input"), true);
$full_name    = trim($data['full_name']    ?? '');
$phone_number = trim($data['phone_number'] ?? '');
$role         = trim($data['role']         ?? '');
$address      = isset($data['address']) ? json_encode($data['address']) : null;

if (empty($id) || empty($full_name) || empty($phone_number) || empty($role)) { echo json_encode(['success'=>false,'message'=>'Missing fields.']); http_response_code(400); exit(); }

try {
    $old = $pdo->prepare("SELECT * FROM users WHERE id=? AND company_id=?"); $old->execute([$id, $companyId]);
    $oldRow = $old->fetch();
    if (!$oldRow) { echo json_encode(['success'=>false,'message'=>'User not found.']); http_response_code(404); exit(); }

    $stmt = $pdo->prepare("UPDATE users SET full_name=?, phone_number=?, address=?, role=?, updated_at=NOW() WHERE id=? AND company_id=?");
    $stmt->execute([$full_name, $phone_number, $address, $role, $id, $companyId]);
    logAudit($pdo, $companyId, $userId, 'update_user', 'users', $id, $oldRow, ['full_name'=>$full_name,'role'=>$role]);
    echo json_encode(['success'=>true,'message'=>'User updated.']);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
