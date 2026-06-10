<?php
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
if (!in_array($userRole,['admin','super_admin','foreman'])) { echo json_encode(['success'=>false,'message'=>'Unauthorized.']); http_response_code(403); exit(); }
$data=json_decode(file_get_contents("php://input"),true);
$membership_id=trim($data['membership_id']??''); $auction_cycle_id=trim($data['auction_cycle_id']??'')?:null;
$payment_type=trim($data['payment_type']??''); $amount=$data['amount']??'';
$dividend_adjusted=$data['dividend_adjusted']??0; $net_payable=$data['net_payable']??$amount;
$payment_mode=trim($data['payment_mode']??''); $due_date=trim($data['due_date']??'');
if (empty($membership_id)||empty($payment_type)||empty($amount)||empty($payment_mode)||empty($due_date)) { echo json_encode(['success'=>false,'message'=>'Missing fields.']); http_response_code(400); exit(); }
try {
    $stmt=$pdo->prepare("INSERT INTO payments (id,company_id,membership_id,auction_cycle_id,payment_type,amount,dividend_adjusted,net_payable,status,payment_mode,due_date) VALUES (UUID(),?,?,?,?,?,?,?,'pending',?,?)");
    $stmt->execute([$companyId,$membership_id,$auction_cycle_id,$payment_type,$amount,$dividend_adjusted,$net_payable,$payment_mode,$due_date]);
    $newId=$pdo->query("SELECT id FROM payments WHERE company_id=".$pdo->quote($companyId)." AND membership_id=".$pdo->quote($membership_id)." ORDER BY due_date DESC LIMIT 1")->fetchColumn();
    logAudit($pdo,$companyId,$userId,'create_payment','payments',$newId,null,['amount'=>$amount,'payment_type'=>$payment_type]);
    echo json_encode(['success'=>true,'message'=>'Payment record created.','id'=>$newId]); http_response_code(201);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
