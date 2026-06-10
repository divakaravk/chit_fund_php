<?php
// PUT /schemes/update_scheme.php?id=xxx
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'PUT') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
if (!in_array($userRole,['admin','super_admin'])) { echo json_encode(['success'=>false,'message'=>'Unauthorized.']); http_response_code(403); exit(); }
$id=$_GET['id']??''; $data=json_decode(file_get_contents("php://input"),true);
$scheme_name=trim($data['scheme_name']??''); $chit_amount=$data['chit_amount']??'';
$duration_months=$data['duration_months']??''; $total_members=$data['total_members']??'';
$monthly_contribution=$data['monthly_contribution']??''; $foreman_commission_pct=$data['foreman_commission_pct']??0;
$bid_type=trim($data['bid_type']??'');
if (empty($id)||empty($scheme_name)||empty($chit_amount)) { echo json_encode(['success'=>false,'message'=>'Missing fields.']); http_response_code(400); exit(); }
try {
    $old=$pdo->prepare("SELECT * FROM chit_schemes WHERE id=? AND company_id=?"); $old->execute([$id,$companyId]); $oldRow=$old->fetch();
    if (!$oldRow) { echo json_encode(['success'=>false,'message'=>'Scheme not found.']); http_response_code(404); exit(); }
    $stmt=$pdo->prepare("UPDATE chit_schemes SET scheme_name=?,chit_amount=?,duration_months=?,total_members=?,monthly_contribution=?,foreman_commission_pct=?,bid_type=? WHERE id=? AND company_id=?");
    $stmt->execute([$scheme_name,$chit_amount,$duration_months,$total_members,$monthly_contribution,$foreman_commission_pct,$bid_type,$id,$companyId]);
    logAudit($pdo,$companyId,$userId,'update_scheme','chit_schemes',$id,$oldRow,['scheme_name'=>$scheme_name]);
    echo json_encode(['success'=>true,'message'=>'Scheme updated.']);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
