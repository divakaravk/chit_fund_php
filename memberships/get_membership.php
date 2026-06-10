<?php
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
$id=trim($_GET['id']??''); $group_id=trim($_GET['group_id']??'');
try {
    if (!empty($id)) {
        $stmt=$pdo->prepare("SELECT m.*,u.full_name,u.phone_number FROM memberships m JOIN users u ON m.user_id=u.id WHERE m.id=? AND m.company_id=?");
        $stmt->execute([$id,$companyId]); $row=$stmt->fetch();
        if (!$row) { echo json_encode(['success'=>false,'message'=>'Membership not found.']); http_response_code(404); exit(); }
        echo json_encode(['success'=>true,'data'=>$row]);
    } elseif (!empty($group_id)) {
        $stmt=$pdo->prepare("SELECT m.*,u.full_name,u.phone_number FROM memberships m JOIN users u ON m.user_id=u.id WHERE m.chit_group_id=? AND m.company_id=? ORDER BY m.ticket_number");
        $stmt->execute([$group_id,$companyId]); $rows=$stmt->fetchAll();
        echo json_encode(['success'=>true,'data'=>$rows,'count'=>count($rows)]);
    } else {
        $stmt=$pdo->prepare("SELECT m.*,u.full_name FROM memberships m JOIN users u ON m.user_id=u.id WHERE m.company_id=? ORDER BY m.joined_at DESC");
        $stmt->execute([$companyId]); $rows=$stmt->fetchAll();
        echo json_encode(['success'=>true,'data'=>$rows,'count'=>count($rows)]);
    }
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
