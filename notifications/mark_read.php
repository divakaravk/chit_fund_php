<?php
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'PATCH') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
$id=trim($_GET['id']??'');
if (empty($id)) { echo json_encode(['success'=>false,'message'=>'ID required.']); http_response_code(400); exit(); }
try {
    $stmt=$pdo->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND company_id=? AND user_id=?");
    $stmt->execute([$id,$companyId,$userId]);
    echo json_encode(['success'=>true,'message'=>'Marked as read.']);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
