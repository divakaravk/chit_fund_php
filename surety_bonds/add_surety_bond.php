<?php
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
if (!in_array($userRole,['admin','super_admin','foreman'])) { echo json_encode(['success'=>false,'message'=>'Unauthorized.']); http_response_code(403); exit(); }
$data=json_decode(file_get_contents("php://input"),true);
$membership_id=trim($data['membership_id']??''); $guarantor_user_id=trim($data['guarantor_user_id']??''); $bond_amount=$data['bond_amount']??''; $valid_until=trim($data['valid_until']??'');
if (empty($membership_id)||empty($guarantor_user_id)||empty($bond_amount)||empty($valid_until)) { echo json_encode(['success'=>false,'message'=>'Missing fields.']); http_response_code(400); exit(); }
try {
    $stmt=$pdo->prepare("INSERT INTO surety_bonds (id,company_id,membership_id,guarantor_user_id,bond_amount,status,valid_until,created_at) VALUES (UUID(),?,?,?,?,'active',?,NOW())");
    $stmt->execute([$companyId,$membership_id,$guarantor_user_id,$bond_amount,$valid_until]);
    $newId=$pdo->query("SELECT id FROM surety_bonds WHERE company_id=".$pdo->quote($companyId)." AND membership_id=".$pdo->quote($membership_id)." ORDER BY created_at DESC LIMIT 1")->fetchColumn();
    logAudit($pdo,$companyId,$userId,'create_surety_bond','surety_bonds',$newId,null,['bond_amount'=>$bond_amount]);
    echo json_encode(['success'=>true,'message'=>'Surety bond created.','id'=>$newId]); http_response_code(201);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
