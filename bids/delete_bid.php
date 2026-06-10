<?php
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
$id=trim($_GET['id']??'');
try {
    $stmt=$pdo->prepare("SELECT b.*,ac.status as ac_status FROM bids b JOIN auction_cycles ac ON b.auction_cycle_id=ac.id WHERE b.id=? AND b.company_id=?"); $stmt->execute([$id,$companyId]); $bid=$stmt->fetch();
    if (!$bid) { echo json_encode(['success'=>false,'message'=>'Bid not found.']); http_response_code(404); exit(); }
    if (!in_array($bid['ac_status'],['scheduled','open'])) { echo json_encode(['success'=>false,'message'=>'Cannot withdraw — auction closed.']); http_response_code(409); exit(); }
    $pdo->prepare("DELETE FROM bids WHERE id=? AND company_id=?")->execute([$id,$companyId]);
    logAudit($pdo,$companyId,$userId,'withdraw_bid','bids',$id,['bid_amount'=>$bid['bid_amount']],null);
    echo json_encode(['success'=>true,'message'=>'Bid withdrawn.']);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
