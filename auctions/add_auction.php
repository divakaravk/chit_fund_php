<?php
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
if (!in_array($userRole,['admin','super_admin','foreman'])) { echo json_encode(['success'=>false,'message'=>'Unauthorized.']); http_response_code(403); exit(); }
$data=json_decode(file_get_contents("php://input"),true);
$chit_group_id=trim($data['chit_group_id']??''); $cycle_month=$data['cycle_month']??'';
$auction_date=trim($data['auction_date']??''); $prize_pool=$data['prize_pool']??''; $is_lucky_draw=$data['is_lucky_draw']??false;
if (empty($chit_group_id)||empty($cycle_month)||empty($auction_date)||empty($prize_pool)) { echo json_encode(['success'=>false,'message'=>'Missing fields.']); http_response_code(400); exit(); }
try {
    $check=$pdo->prepare("SELECT id FROM auction_cycles WHERE company_id=? AND chit_group_id=? AND cycle_month=?"); $check->execute([$companyId,$chit_group_id,$cycle_month]);
    if ($check->rowCount()>0) { echo json_encode(['success'=>false,'message'=>'Auction exists for this month.']); http_response_code(409); exit(); }
    $stmt=$pdo->prepare("INSERT INTO auction_cycles (id,company_id,chit_group_id,cycle_month,auction_date,status,prize_pool,is_lucky_draw) VALUES (UUID(),?,?,?,?,'scheduled',?,?)");
    $stmt->execute([$companyId,$chit_group_id,$cycle_month,$auction_date,$prize_pool,$is_lucky_draw?1:0]);
    $newId=$pdo->query("SELECT id FROM auction_cycles WHERE company_id=".$pdo->quote($companyId)." AND chit_group_id=".$pdo->quote($chit_group_id)." AND cycle_month=$cycle_month")->fetchColumn();
    logAudit($pdo,$companyId,$userId,'create_auction','auction_cycles',$newId,null,['cycle_month'=>$cycle_month,'prize_pool'=>$prize_pool]);
    echo json_encode(['success'=>true,'message'=>'Auction created.','id'=>$newId]); http_response_code(201);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
