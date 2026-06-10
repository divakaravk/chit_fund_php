<?php
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
if (!in_array($userRole,['admin','super_admin'])) { echo json_encode(['success'=>false,'message'=>'Unauthorized.']); http_response_code(403); exit(); }
$id=trim($_GET['id']??'');
try {
    $check=$pdo->prepare("SELECT id FROM bids WHERE auction_cycle_id=? AND company_id=? LIMIT 1"); $check->execute([$id,$companyId]);
    if ($check->rowCount()>0) { echo json_encode(['success'=>false,'message'=>'Cannot delete — bids exist.']); http_response_code(409); exit(); }
    $old=$pdo->prepare("SELECT * FROM auction_cycles WHERE id=? AND company_id=? AND status='scheduled'"); $old->execute([$id,$companyId]); $oldRow=$old->fetch();
    if (!$oldRow) { echo json_encode(['success'=>false,'message'=>'Not found or not scheduled.']); http_response_code(404); exit(); }
    $pdo->prepare("DELETE FROM auction_cycles WHERE id=? AND company_id=?")->execute([$id,$companyId]);
    logAudit($pdo,$companyId,$userId,'delete_auction','auction_cycles',$id,$oldRow,null);
    echo json_encode(['success'=>true,'message'=>'Auction deleted.']);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
