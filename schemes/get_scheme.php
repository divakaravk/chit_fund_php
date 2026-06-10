<?php
// GET /schemes/get_scheme.php | ?id=xxx
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
$id = trim($_GET['id'] ?? '');
try {
    if (!empty($id)) {
        $stmt = $pdo->prepare("SELECT * FROM chit_schemes WHERE id=? AND company_id=?");
        $stmt->execute([$id,$companyId]); $row=$stmt->fetch();
        if (!$row) { echo json_encode(['success'=>false,'message'=>'Scheme not found.']); http_response_code(404); exit(); }
        echo json_encode(['success'=>true,'data'=>$row]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM chit_schemes WHERE company_id=? ORDER BY created_at DESC");
        $stmt->execute([$companyId]); $rows=$stmt->fetchAll();
        echo json_encode(['success'=>true,'data'=>$rows,'count'=>count($rows)]);
    }
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
