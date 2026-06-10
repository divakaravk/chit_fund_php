<?php
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
try {
    $stmt=$pdo->prepare("SELECT * FROM notifications WHERE company_id=? AND user_id=? ORDER BY created_at DESC LIMIT 50");
    $stmt->execute([$companyId,$userId]); $rows=$stmt->fetchAll();
    echo json_encode(['success'=>true,'data'=>$rows,'count'=>count($rows)]);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
