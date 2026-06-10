<?php
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
if (!in_array($userRole,['admin','super_admin','foreman'])) { echo json_encode(['success'=>false,'message'=>'Unauthorized.']); http_response_code(403); exit(); }
$data=json_decode(file_get_contents("php://input"),true);
$chit_group_id=trim($data['chit_group_id']??''); $user_id=trim($data['user_id']??''); $ticket_number=$data['ticket_number']??'';
if (empty($chit_group_id)||empty($user_id)||empty($ticket_number)) { echo json_encode(['success'=>false,'message'=>'Missing fields.']); http_response_code(400); exit(); }
try {
    $check=$pdo->prepare("SELECT id FROM memberships WHERE company_id=? AND chit_group_id=? AND ticket_number=?"); $check->execute([$companyId,$chit_group_id,$ticket_number]);
    if ($check->rowCount()>0) { echo json_encode(['success'=>false,'message'=>'Ticket number taken.']); http_response_code(409); exit(); }
    $stmt=$pdo->prepare("INSERT INTO memberships (id,company_id,chit_group_id,user_id,ticket_number,status,has_won_auction,total_paid,total_due,total_dividend_earned,joined_at,updated_at) VALUES (UUID(),?,?,?,?,'active',0,0,0,0,NOW(),NOW())");
    $stmt->execute([$companyId,$chit_group_id,$user_id,$ticket_number]);
    $newId=$pdo->query("SELECT id FROM memberships WHERE company_id=".$pdo->quote($companyId)." AND chit_group_id=".$pdo->quote($chit_group_id)." AND user_id=".$pdo->quote($user_id))->fetchColumn();
    logAudit($pdo,$companyId,$userId,'create_membership','memberships',$newId,null,['user_id'=>$user_id,'ticket_number'=>$ticket_number]);
    echo json_encode(['success'=>true,'message'=>'Member enrolled.','id'=>$newId]); http_response_code(201);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
