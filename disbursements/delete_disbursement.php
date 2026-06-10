<?php
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
if (!in_array($userRole,['admin','super_admin'])) { echo json_encode(['success'=>false,'message'=>'Unauthorized.']); http_response_code(403); exit(); }
$id=trim($_GET['id']??'');
try {
    $old=$pdo->prepare("SELECT * FROM prize_disbursements WHERE id=? AND company_id=?"); $old->execute([$id,$companyId]); $oldRow=$old->fetch();
    if (!$oldRow) { echo json_encode(['success'=>false,'message'=>'Not found.']); http_response_code(404); exit(); }
    if ($oldRow['status']==='disbursed') { echo json_encode(['success'=>false,'message'=>'Cannot delete — already disbursed.']); http_response_code(409); exit(); }
    $pdo->prepare("DELETE FROM prize_disbursements WHERE id=? AND company_id=?")->execute([$id,$companyId]);
    logAudit($pdo,$companyId,$userId,'delete_disbursement','prize_disbursements',$id,$oldRow,null);
    echo json_encode(['success'=>true,'message'=>'Disbursement deleted.']);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
