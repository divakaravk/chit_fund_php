<?php
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'PUT') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
if (!in_array($userRole,['admin','super_admin','foreman'])) { echo json_encode(['success'=>false,'message'=>'Unauthorized.']); http_response_code(403); exit(); }
$id=trim($_GET['id']??''); $data=json_decode(file_get_contents("php://input"),true);
$total_paid=$data['total_paid']??0; $total_due=$data['total_due']??0; $total_dividend_earned=$data['total_dividend_earned']??0;
$has_won_auction=$data['has_won_auction']??false; $won_auction_month=$data['won_auction_month']??null;
if (empty($id)) { echo json_encode(['success'=>false,'message'=>'Membership ID required.']); http_response_code(400); exit(); }
try {
    $old=$pdo->prepare("SELECT * FROM memberships WHERE id=? AND company_id=?"); $old->execute([$id,$companyId]); $oldRow=$old->fetch();
    if (!$oldRow) { echo json_encode(['success'=>false,'message'=>'Membership not found.']); http_response_code(404); exit(); }
    $pdo->prepare("UPDATE memberships SET total_paid=?,total_due=?,total_dividend_earned=?,has_won_auction=?,won_auction_month=?,updated_at=NOW() WHERE id=? AND company_id=?")->execute([$total_paid,$total_due,$total_dividend_earned,$has_won_auction?1:0,$won_auction_month,$id,$companyId]);
    logAudit($pdo,$companyId,$userId,'update_membership','memberships',$id,$oldRow,['total_paid'=>$total_paid]);
    echo json_encode(['success'=>true,'message'=>'Membership updated.']);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
