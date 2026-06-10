<?php
// DELETE /users/delete_user.php?id=xxx
require_once __DIR__ . '/../config/common.php';

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
if (!in_array($userRole, ['admin','super_admin'])) { echo json_encode(['success'=>false,'message'=>'Unauthorized.']); http_response_code(403); exit(); }

$id = trim($_GET['id'] ?? '');
if (empty($id)) { echo json_encode(['success'=>false,'message'=>'User ID required.']); http_response_code(400); exit(); }

try {
    $check = $pdo->prepare("SELECT id, status FROM users WHERE id=? AND company_id=?"); $check->execute([$id, $companyId]);
    $user = $check->fetch();
    if (!$user) { echo json_encode(['success'=>false,'message'=>'User not found.']); http_response_code(404); exit(); }

    $stmt = $pdo->prepare("UPDATE users SET status='inactive', updated_at=NOW() WHERE id=? AND company_id=?");
    $stmt->execute([$id, $companyId]);
    logAudit($pdo, $companyId, $userId, 'delete_user', 'users', $id, ['status'=>$user['status']], ['status'=>'inactive']);
    echo json_encode(['success'=>true,'message'=>'User deactivated.']);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
