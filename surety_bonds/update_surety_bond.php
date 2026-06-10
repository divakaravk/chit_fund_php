<?php
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'PUT') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
if (!in_array($userRole,['admin','super_admin','foreman'])) { echo json_encode(['success'=>false,'message'=>'Unauthorized.']); http_response_code(403); exit(); }
$id=trim($_GET['id']??''); $data=json_decode(file_get_contents("php://input"),true); $status=trim($data['status']??''); $valid_until=trim($data['valid_until']??'')?:null;
if (empty($id)||empty($status)) { echo json_encode(['success'=>false,'message'=>'Missing id or status.']); http_response_code(400); exit(); }
try {
    $old=$pdo->prepare("SELECT * FROM surety_bonds WHERE id=? AND company_id=?"); $old->execute([$id,$companyId]); $oldRow=$old->fetch();
    if (!$oldRow) { echo json_encode(['success'=>false,'message'=>'Bond not found.']); http_response_code(404); exit(); }
    $pdo->prepare("UPDATE surety_bonds SET status=?,valid_until=COALESCE(?,valid_until) WHERE id=? AND company_id=?")->execute([$status,$valid_until,$id,$companyId]);
    logAudit($pdo,$companyId,$userId,'update_surety_bond','surety_bonds',$id,['status'=>$oldRow['status']],['status'=>$status]);
    echo json_encode(['success'=>true,'message'=>'Bond updated to '.$status.'.']);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
