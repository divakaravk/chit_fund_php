<?php
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
if (!in_array($userRole,['admin','super_admin'])) { echo json_encode(['success'=>false,'message'=>'Unauthorized.']); http_response_code(403); exit(); }
$data=json_decode(file_get_contents("php://input"),true);
$auction_cycle_id=trim($data['auction_cycle_id']??''); $membership_id=trim($data['membership_id']??'');
$gross_amount=$data['gross_amount']??''; $foreman_commission=$data['foreman_commission']??0;
$bid_discount=$data['bid_discount']??0; $net_amount=$data['net_amount']??'';
if (empty($auction_cycle_id)||empty($membership_id)||empty($gross_amount)||empty($net_amount)) { echo json_encode(['success'=>false,'message'=>'Missing fields.']); http_response_code(400); exit(); }
try {
    $check=$pdo->prepare("SELECT id FROM prize_disbursements WHERE company_id=? AND auction_cycle_id=?"); $check->execute([$companyId,$auction_cycle_id]);
    if ($check->rowCount()>0) { echo json_encode(['success'=>false,'message'=>'Disbursement already exists.']); http_response_code(409); exit(); }
    $stmt=$pdo->prepare("INSERT INTO prize_disbursements (id,company_id,auction_cycle_id,membership_id,gross_amount,foreman_commission,bid_discount,net_amount,status) VALUES (UUID(),?,?,?,?,?,?,?,'pending')");
    $stmt->execute([$companyId,$auction_cycle_id,$membership_id,$gross_amount,$foreman_commission,$bid_discount,$net_amount]);
    $newId=$pdo->query("SELECT id FROM prize_disbursements WHERE company_id=".$pdo->quote($companyId)." AND auction_cycle_id=".$pdo->quote($auction_cycle_id))->fetchColumn();
    logAudit($pdo,$companyId,$userId,'create_disbursement','prize_disbursements',$newId,null,['net_amount'=>$net_amount]);
    echo json_encode(['success'=>true,'message'=>'Disbursement created.','id'=>$newId]); http_response_code(201);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
