<?php
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
if (!in_array($userRole,['admin','super_admin','foreman'])) { echo json_encode(['success'=>false,'message'=>'Unauthorized.']); http_response_code(403); exit(); }
$id=trim($_GET['id']??''); $data=json_decode(file_get_contents("php://input"),true); $payment_mode=trim($data['payment_mode']??'');
if (empty($id)) { echo json_encode(['success'=>false,'message'=>'Payment ID required.']); http_response_code(400); exit(); }
try {
    $old=$pdo->prepare("SELECT * FROM payments WHERE id=? AND company_id=?"); $old->execute([$id,$companyId]); $oldRow=$old->fetch();
    if (!$oldRow) { echo json_encode(['success'=>false,'message'=>'Not found.']); http_response_code(404); exit(); }
    if ($oldRow['status']==='paid') { echo json_encode(['success'=>false,'message'=>'Already paid.']); http_response_code(409); exit(); }
    $pdo->prepare("UPDATE payments SET status='paid',payment_mode=COALESCE(NULLIF(?,''),payment_mode),paid_at=NOW() WHERE id=? AND company_id=?")->execute([$payment_mode,$id,$companyId]);
    logAudit($pdo,$companyId,$userId,'mark_paid','payments',$id,['status'=>$oldRow['status']],['status'=>'paid']);
    echo json_encode(['success'=>true,'message'=>'Payment marked as paid.']);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
