<?php
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
if (!in_array($userRole,['admin','super_admin'])) { echo json_encode(['success'=>false,'message'=>'Unauthorized.']); http_response_code(403); exit(); }
$data=json_decode(file_get_contents("php://input"),true);
$scheme_id=trim($data['scheme_id']??''); $group_code=trim($data['group_code']??'');
$foreman_user_id=trim($data['foreman_user_id']??''); $start_date=trim($data['start_date']??'');
$next_auction_date=trim($data['next_auction_date']??'')?:null;
if (empty($scheme_id)||empty($group_code)||empty($foreman_user_id)||empty($start_date)) { echo json_encode(['success'=>false,'message'=>'Missing fields.']); http_response_code(400); exit(); }
try {
    $check=$pdo->prepare("SELECT id FROM chit_groups WHERE company_id=? AND group_code=?"); $check->execute([$companyId,$group_code]);
    if ($check->rowCount()>0) { echo json_encode(['success'=>false,'message'=>'Group code exists.']); http_response_code(409); exit(); }
    $stmt=$pdo->prepare("INSERT INTO chit_groups (id,company_id,scheme_id,group_code,foreman_user_id,status,current_month,next_auction_date,start_date,created_at,updated_at) VALUES (UUID(),?,?,?,?,'active',1,?,?,NOW(),NOW())");
    $stmt->execute([$companyId,$scheme_id,$group_code,$foreman_user_id,$next_auction_date,$start_date]);
    $newId=$pdo->query("SELECT id FROM chit_groups WHERE company_id=".$pdo->quote($companyId)." AND group_code=".$pdo->quote($group_code))->fetchColumn();
    logAudit($pdo,$companyId,$userId,'create_group','chit_groups',$newId,null,['group_code'=>$group_code]);
    echo json_encode(['success'=>true,'message'=>'Group created.','id'=>$newId]); http_response_code(201);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
