<?php
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
if (!in_array($userRole,['admin','super_admin','foreman'])) { echo json_encode(['success'=>false,'message'=>'Unauthorized.']); http_response_code(403); exit(); }
$id=trim($_GET['id']??''); $data=json_decode(file_get_contents("php://input"),true);
$winning_bid_amount=$data['winning_bid_amount']??''; $foreman_commission=$data['foreman_commission']??0;
$dividend_per_member=$data['dividend_per_member']??0; $winner_membership_id=trim($data['winner_membership_id']??'');
if (empty($id)||empty($winning_bid_amount)||empty($winner_membership_id)) { echo json_encode(['success'=>false,'message'=>'Missing fields.']); http_response_code(400); exit(); }
try {
    $old=$pdo->prepare("SELECT * FROM auction_cycles WHERE id=? AND company_id=?"); $old->execute([$id,$companyId]); $oldRow=$old->fetch();
    if (!$oldRow) { echo json_encode(['success'=>false,'message'=>'Auction not found.']); http_response_code(404); exit(); }
    if ($oldRow['status']==='closed') { echo json_encode(['success'=>false,'message'=>'Already closed.']); http_response_code(409); exit(); }
    $pdo->prepare("UPDATE auction_cycles SET status='closed',winning_bid_amount=?,foreman_commission=?,dividend_per_member=?,winner_membership_id=?,closed_at=NOW() WHERE id=? AND company_id=?")->execute([$winning_bid_amount,$foreman_commission,$dividend_per_member,$winner_membership_id,$id,$companyId]);
    logAudit($pdo,$companyId,$userId,'close_auction','auction_cycles',$id,$oldRow,['status'=>'closed','winner_membership_id'=>$winner_membership_id]);
    echo json_encode(['success'=>true,'message'=>'Auction closed.']);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
