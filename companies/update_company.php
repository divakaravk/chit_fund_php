<?php
// PUT /companies/update_company.php
require_once __DIR__ . '/../config/common.php';

if ($_SERVER['REQUEST_METHOD'] !== 'PUT') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }
if ($userRole !== 'super_admin' && $userRole !== 'admin') { echo json_encode(['success'=>false,'message'=>'Unauthorized.']); http_response_code(403); exit(); }

$data         = json_decode(file_get_contents("php://input"), true);
$company_name = trim($data['company_name'] ?? '');
$owner_name   = trim($data['owner_name']   ?? '');
$phone        = trim($data['phone']        ?? '');
$address      = isset($data['address']) ? json_encode($data['address']) : null;

if (empty($company_name) || empty($owner_name)) { echo json_encode(['success'=>false,'message'=>'Missing fields.']); http_response_code(400); exit(); }

try {
    $stmt = $pdo->prepare("UPDATE companies SET company_name=?, owner_name=?, phone=?, address=?, updated_at=NOW() WHERE id=?");
    $stmt->execute([$company_name, $owner_name, $phone, $address, $companyId]);
    logAudit($pdo, $companyId, $userId, 'update_company', 'companies', $companyId, null, ['company_name'=>$company_name]);
    echo json_encode(['success'=>true,'message'=>'Company updated.']);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
