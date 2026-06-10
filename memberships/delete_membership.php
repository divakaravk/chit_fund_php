<?php
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
if (!in_array($userRole,['admin','super_admin'])) { echo json_encode(['success'=>false,'message'=>'Unauthorized.']); http_response_code(403); exit(); }
$id=trim($_GET['id']??'');
if (empty($id)) { echo json_encode(['success'=>false,'message'=>'Membership ID required.']); http_response_code(400); exit(); }
try {
    $check=$pdo->prepare("SELECT id FROM payments WHERE membership_id=? AND company_id=? LIMIT 1"); $check->execute([$id,$companyId]);
    if ($check->rowCount()>0) { echo json_encode(['success'=>false,'message'=>'Cannot delete — payments exist.']); http_response_code(409); exit(); }
    $old=$pdo->prepare("SELECT * FROM memberships WHERE id=? AND company_id=?"); $old->execute([$id,$companyId]); $oldRow=$old->fetch();
    if (!$oldRow) { echo json_encode(['success'=>false,'message'=>'Membership not found.']); http_response_code(404); exit(); }
    $pdo->prepare("DELETE FROM memberships WHERE id=? AND company_id=?")->execute([$id,$companyId]);
    logAudit($pdo,$companyId,$userId,'delete_membership','memberships',$id,$oldRow,null);
    echo json_encode(['success'=>true,'message'=>'Membership removed.']);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
