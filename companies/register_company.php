<?php
// POST /companies/register_company.php
require_once __DIR__ . '/../config/common.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['success'=>false,'message'=>'Method not allowed.']); http_response_code(405); exit(); }

$data         = json_decode(file_get_contents("php://input"), true);
$company_name = trim($data['company_name'] ?? '');
$company_code = trim($data['company_code'] ?? '');
$owner_name   = trim($data['owner_name']   ?? '');
$email        = trim($data['email']        ?? '');
$phone        = trim($data['phone']        ?? '');
$address      = isset($data['address']) ? json_encode($data['address']) : null;

if (empty($company_name) || empty($company_code) || empty($owner_name) || empty($email)) {
    echo json_encode(['success'=>false,'message'=>'Missing fields: company_name, company_code, owner_name, email.']);
    http_response_code(400); exit();
}

try {
    $check = $pdo->prepare("SELECT id FROM companies WHERE email=? OR company_code=?");
    $check->execute([$email, $company_code]);
    if ($check->rowCount() > 0) { echo json_encode(['success'=>false,'message'=>'Email or company code already registered.']); http_response_code(409); exit(); }

    $stmt = $pdo->prepare("INSERT INTO companies (id, company_name, company_code, owner_name, email, phone, address, plan, status, trial_ends_at, created_at, updated_at)
                           VALUES (UUID(), ?, ?, ?, ?, ?, ?, 'trial', 'active', DATE_ADD(NOW(), INTERVAL 30 DAY), NOW(), NOW())");
    $stmt->execute([$company_name, $company_code, $owner_name, $email, $phone, $address]);

    $newId = $pdo->query("SELECT id FROM companies WHERE email=" . $pdo->quote($email))->fetchColumn();
    echo json_encode(['success'=>true,'message'=>'Company registered. Trial starts now.','company_id'=>$newId]);
    http_response_code(201);
} catch (PDOException $e) { error_log($e->getMessage()); echo json_encode(['success'=>false,'message'=>$e->getMessage()]); http_response_code(500); }
