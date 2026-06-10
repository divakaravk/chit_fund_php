<?php
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'PUT') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
if (!in_array($userRole,['admin','super_admin'])) { echo json_encode(['success'=>false,'message'=>'Unauthorized.']); http_response_code(403); exit(); }
$id=trim($_GET['id']??''); $data=json_decode(file_get_contents("php://input"),true);
$foreman_user_id=trim($data['foreman_user_id']??''); $next_auction_date=trim($data['next_auction_date']??'')?:null; $current_month=$data['current_month']??'';
if (empty($id)) { echo json_encode(['success'=>false,'message'=>'Group ID required.']); http_response_code(400); exit(); }
try {
    $old=$pdo->prepare("SELECT * FROM chit_groups WHERE id=? AND company_id=?"); $old->execute([$id,$companyId]); $oldRow=$old->fetch();
    if (!$oldRow) { echo json_encode(['success'=>false,'message'=>'Group not found.']); http_response_code(404); exit(); }
    $pdo->prepare("UPDATE chit_groups SET foreman_user_id=?,next_auction_date=?,current_month=?,updated_at=NOW() WHERE id=? AND company_id=?")->execute([$foreman_user_id,$next_auction_date,$current_month,$id,$companyId]);
    logAudit($pdo,$companyId,$userId,'update_group','chit_groups',$id,$oldRow,['current_month'=>$current_month]);
    echo json_encode(['success'=>true,'message'=>'Group updated.']);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
