<?php
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
$id=trim($_GET['id']??'');
try {
    $pdo->prepare("DELETE FROM notifications WHERE id=? AND company_id=? AND user_id=?")->execute([$id,$companyId,$userId]);
    echo json_encode(['success'=>true,'message'=>'Notification deleted.']);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
