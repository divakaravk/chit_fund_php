<?php
// DELETE /schemes/delete_scheme.php?id=xxx
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
if (!in_array($userRole,['admin','super_admin'])) { echo json_encode(['success'=>false,'message'=>'Unauthorized.']); http_response_code(403); exit(); }
$id=trim($_GET['id']??'');
if (empty($id)) { echo json_encode(['success'=>false,'message'=>'Scheme ID required.']); http_response_code(400); exit(); }
try {
    $check=$pdo->prepare("SELECT id FROM chit_groups WHERE scheme_id=? AND company_id=? LIMIT 1"); $check->execute([$id,$companyId]);
    if ($check->rowCount()>0) { echo json_encode(['success'=>false,'message'=>'Cannot delete — groups exist. Deactivate instead.']); http_response_code(409); exit(); }
    $old=$pdo->prepare("SELECT * FROM chit_schemes WHERE id=? AND company_id=?"); $old->execute([$id,$companyId]); $oldRow=$old->fetch();
    if (!$oldRow) { echo json_encode(['success'=>false,'message'=>'Scheme not found.']); http_response_code(404); exit(); }
    $pdo->prepare("DELETE FROM chit_schemes WHERE id=? AND company_id=?")->execute([$id,$companyId]);
    logAudit($pdo,$companyId,$userId,'delete_scheme','chit_schemes',$id,$oldRow,null);
    echo json_encode(['success'=>true,'message'=>'Scheme deleted.']);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
