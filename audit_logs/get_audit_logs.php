<?php
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
if (!in_array($userRole,['admin','super_admin'])) { echo json_encode(['success'=>false,'message'=>'Unauthorized.']); http_response_code(403); exit(); }
$entity_type=trim($_GET['entity_type']??''); $entity_id=trim($_GET['entity_id']??''); $limit=min((int)($_GET['limit']??50),200);
try {
    if (!empty($entity_type)&&!empty($entity_id)) {
        $stmt=$pdo->prepare("SELECT al.*,u.full_name as actor_name FROM audit_logs al LEFT JOIN users u ON al.actor_user_id=u.id WHERE al.company_id=? AND al.entity_type=? AND al.entity_id=? ORDER BY al.created_at DESC LIMIT ?");
        $stmt->execute([$companyId,$entity_type,$entity_id,$limit]);
    } elseif (!empty($entity_type)) {
        $stmt=$pdo->prepare("SELECT al.*,u.full_name as actor_name FROM audit_logs al LEFT JOIN users u ON al.actor_user_id=u.id WHERE al.company_id=? AND al.entity_type=? ORDER BY al.created_at DESC LIMIT ?");
        $stmt->execute([$companyId,$entity_type,$limit]);
    } else {
        $stmt=$pdo->prepare("SELECT al.*,u.full_name as actor_name FROM audit_logs al LEFT JOIN users u ON al.actor_user_id=u.id WHERE al.company_id=? ORDER BY al.created_at DESC LIMIT ?");
        $stmt->execute([$companyId,$limit]);
    }
    $rows=$stmt->fetchAll();
    echo json_encode(['success'=>true,'data'=>$rows,'count'=>count($rows)]);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
