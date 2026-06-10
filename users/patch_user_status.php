<?php
// PATCH /users/patch_user_status.php?id=xxx
require_once __DIR__ . '/../config/common.php';

if ($_SERVER['REQUEST_METHOD'] !== 'PATCH') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
if (!in_array($userRole, ['admin','super_admin'])) { echo json_encode(['success'=>false,'message'=>'Unauthorized.']); http_response_code(403); exit(); }

$id     = trim($_GET['id'] ?? '');
$data   = json_decode(file_get_contents("php://input"), true);
$status = trim($data['status'] ?? '');

if (empty($id) || empty($status)) { echo json_encode(['success'=>false,'message'=>'Missing id or status.']); http_response_code(400); exit(); }
if (!in_array($status, ['active','inactive'])) { echo json_encode(['success'=>false,'message'=>'Invalid status.']); http_response_code(400); exit(); }

try {
    $old = $pdo->prepare("SELECT status FROM users WHERE id=? AND company_id=?"); $old->execute([$id, $companyId]);
    $oldRow = $old->fetch();
    if (!$oldRow) { echo json_encode(['success'=>false,'message'=>'User not found.']); http_response_code(404); exit(); }

    $stmt = $pdo->prepare("UPDATE users SET status=?, updated_at=NOW() WHERE id=? AND company_id=?");
    $stmt->execute([$status, $id, $companyId]);
    logAudit($pdo, $companyId, $userId, 'patch_user_status', 'users', $id, ['status'=>$oldRow['status']], ['status'=>$status]);
    echo json_encode(['success'=>true,'message'=>'User status updated to '.$status.'.']);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
