<?php
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
if (!in_array($userRole,['admin','super_admin'])) { echo json_encode(['success'=>false,'message'=>'Unauthorized.']); http_response_code(403); exit(); }
$data=json_decode(file_get_contents("php://input"),true);
$user_id=trim($data['user_id']??''); $type=trim($data['type']??''); $title=trim($data['title']??''); $body=trim($data['body']??'');
if (empty($user_id)||empty($type)||empty($title)||empty($body)) { echo json_encode(['success'=>false,'message'=>'Missing fields.']); http_response_code(400); exit(); }
try {
    $stmt=$pdo->prepare("INSERT INTO notifications (id,company_id,user_id,type,title,body,is_read,created_at) VALUES (UUID(),?,?,?,?,?,0,NOW())");
    $stmt->execute([$companyId,$user_id,$type,$title,$body]);
    echo json_encode(['success'=>true,'message'=>'Notification sent.']); http_response_code(201);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
