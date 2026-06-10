<?php
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
$id=trim($_GET['id']??''); $group_id=trim($_GET['group_id']??'');
try {
    if (!empty($id)) {
        $stmt=$pdo->prepare("SELECT * FROM auction_cycles WHERE id=? AND company_id=?"); $stmt->execute([$id,$companyId]); $row=$stmt->fetch();
        if (!$row) { echo json_encode(['success'=>false,'message'=>'Not found.']); http_response_code(404); exit(); }
        echo json_encode(['success'=>true,'data'=>$row]);
    } elseif (!empty($group_id)) {
        $stmt=$pdo->prepare("SELECT * FROM auction_cycles WHERE chit_group_id=? AND company_id=? ORDER BY cycle_month"); $stmt->execute([$group_id,$companyId]); $rows=$stmt->fetchAll();
        echo json_encode(['success'=>true,'data'=>$rows,'count'=>count($rows)]);
    } else {
        $stmt=$pdo->prepare("SELECT * FROM auction_cycles WHERE company_id=? ORDER BY auction_date DESC"); $stmt->execute([$companyId]); $rows=$stmt->fetchAll();
        echo json_encode(['success'=>true,'data'=>$rows,'count'=>count($rows)]);
    }
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
