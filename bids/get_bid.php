<?php
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
$auction_id=trim($_GET['auction_id']??'');
if (empty($auction_id)) { echo json_encode(['success'=>false,'message'=>'auction_id required.']); http_response_code(400); exit(); }
try {
    $stmt=$pdo->prepare("SELECT b.*,u.full_name FROM bids b JOIN memberships m ON b.membership_id=m.id JOIN users u ON m.user_id=u.id WHERE b.auction_cycle_id=? AND b.company_id=? ORDER BY b.bid_amount DESC");
    $stmt->execute([$auction_id,$companyId]); $rows=$stmt->fetchAll();
    echo json_encode(['success'=>true,'data'=>$rows,'count'=>count($rows)]);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
