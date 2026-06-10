<?php
// POST /schemes/add_scheme.php
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
if (!in_array($userRole, ['admin','super_admin'])) { echo json_encode(['success'=>false,'message'=>'Unauthorized.']); http_response_code(403); exit(); }

$data                   = json_decode(file_get_contents("php://input"), true);
$scheme_name            = trim($data['scheme_name']            ?? '');
$scheme_code            = trim($data['scheme_code']            ?? '');
$chit_amount            = $data['chit_amount']                 ?? '';
$duration_months        = $data['duration_months']             ?? '';
$total_members          = $data['total_members']               ?? '';
$monthly_contribution   = $data['monthly_contribution']        ?? '';
$foreman_commission_pct = $data['foreman_commission_pct']      ?? 0;
$bid_type               = trim($data['bid_type']               ?? '');

if (empty($scheme_name)||empty($chit_amount)||empty($duration_months)||empty($total_members)||empty($bid_type)) {
    echo json_encode(['success'=>false,'message'=>'Missing required fields.']); http_response_code(400); exit();
}
try {
    if (!empty($scheme_code)) {
        $check = $pdo->prepare("SELECT id FROM chit_schemes WHERE company_id=? AND scheme_code=?");
        $check->execute([$companyId,$scheme_code]);
        if ($check->rowCount()>0) { echo json_encode(['success'=>false,'message'=>'Scheme code exists.']); http_response_code(409); exit(); }
    }
    $stmt = $pdo->prepare("INSERT INTO chit_schemes (id,company_id,scheme_name,scheme_code,chit_amount,duration_months,total_members,monthly_contribution,foreman_commission_pct,bid_type,status,created_at)
                           VALUES (UUID(),?,?,?,?,?,?,?,?,?,'active',NOW())");
    $stmt->execute([$companyId,$scheme_name,$scheme_code,$chit_amount,$duration_months,$total_members,$monthly_contribution,$foreman_commission_pct,$bid_type]);
    $newId = $pdo->query("SELECT id FROM chit_schemes WHERE company_id=".$pdo->quote($companyId)." AND scheme_name=".$pdo->quote($scheme_name)." ORDER BY created_at DESC LIMIT 1")->fetchColumn();
    logAudit($pdo,$companyId,$userId,'create_scheme','chit_schemes',$newId,null,['scheme_name'=>$scheme_name]);
    echo json_encode(['success'=>true,'message'=>'Scheme created.','id'=>$newId]); http_response_code(201);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
