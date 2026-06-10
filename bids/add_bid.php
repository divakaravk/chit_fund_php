<?php
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
$data=json_decode(file_get_contents("php://input"),true);
$auction_cycle_id=trim($data['auction_cycle_id']??''); $membership_id=trim($data['membership_id']??''); $bid_amount=$data['bid_amount']??'';
if (empty($auction_cycle_id)||empty($membership_id)||empty($bid_amount)) { echo json_encode(['success'=>false,'message'=>'Missing fields.']); http_response_code(400); exit(); }
try {
    $ac=$pdo->prepare("SELECT status FROM auction_cycles WHERE id=? AND company_id=?"); $ac->execute([$auction_cycle_id,$companyId]); $acRow=$ac->fetch();
    if (!$acRow||!in_array($acRow['status'],['scheduled','open'])) { echo json_encode(['success'=>false,'message'=>'Auction not open.']); http_response_code(409); exit(); }
    $check=$pdo->prepare("SELECT id FROM bids WHERE company_id=? AND auction_cycle_id=? AND membership_id=?"); $check->execute([$companyId,$auction_cycle_id,$membership_id]);
    if ($check->rowCount()>0) { echo json_encode(['success'=>false,'message'=>'Bid already submitted.']); http_response_code(409); exit(); }
    $stmt=$pdo->prepare("INSERT INTO bids (id,company_id,auction_cycle_id,membership_id,bid_amount,status,submitted_at) VALUES (UUID(),?,?,?,?,'submitted',NOW())");
    $stmt->execute([$companyId,$auction_cycle_id,$membership_id,$bid_amount]);
    $newId=$pdo->query("SELECT id FROM bids WHERE company_id=".$pdo->quote($companyId)." AND auction_cycle_id=".$pdo->quote($auction_cycle_id)." AND membership_id=".$pdo->quote($membership_id))->fetchColumn();
    logAudit($pdo,$companyId,$userId,'submit_bid','bids',$newId,null,['bid_amount'=>$bid_amount]);
    echo json_encode(['success'=>true,'message'=>'Bid submitted.','id'=>$newId]); http_response_code(201);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
