<?php
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
if (!in_array($userRole,['admin','super_admin'])) { echo json_encode(['success'=>false,'message'=>'Unauthorized.']); http_response_code(403); exit(); }
$id=trim($_GET['id']??''); $data=json_decode(file_get_contents("php://input"),true); $utr_number=trim($data['utr_number']??'');
if (empty($id)) { echo json_encode(['success'=>false,'message'=>'ID required.']); http_response_code(400); exit(); }
try {
    $old=$pdo->prepare("SELECT * FROM prize_disbursements WHERE id=? AND company_id=?"); $old->execute([$id,$companyId]); $oldRow=$old->fetch();
    if (!$oldRow) { echo json_encode(['success'=>false,'message'=>'Not found.']); http_response_code(404); exit(); }
    if ($oldRow['status']==='disbursed') { echo json_encode(['success'=>false,'message'=>'Already disbursed.']); http_response_code(409); exit(); }
    $pdo->prepare("UPDATE prize_disbursements SET status='disbursed',utr_number=?,disbursed_at=NOW() WHERE id=? AND company_id=?")->execute([$utr_number,$id,$companyId]);
    logAudit($pdo,$companyId,$userId,'confirm_disbursement','prize_disbursements',$id,$oldRow,['status'=>'disbursed','utr_number'=>$utr_number]);
    echo json_encode(['success'=>true,'message'=>'Disbursement confirmed.']);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
