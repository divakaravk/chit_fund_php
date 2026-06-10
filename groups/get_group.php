<?php
require_once __DIR__ . '/../config/common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    http_response_code(405); exit();
}

$id = trim($_GET['id'] ?? '');

// member_count subquery — counts active memberships for each group
$memberCountSub = "(SELECT COUNT(*) FROM memberships m WHERE m.chit_group_id = g.id AND m.status = 'active')";

try {
    if (!empty($id)) {
        $stmt = $pdo->prepare(
            "SELECT g.*, s.scheme_name, s.chit_amount, $memberCountSub AS member_count
             FROM chit_groups g
             JOIN chit_schemes s ON g.scheme_id = s.id
             WHERE g.id = ? AND g.company_id = ?"
        );
        $stmt->execute([$id, $companyId]);
        $row = $stmt->fetch();
        if (!$row) {
            echo json_encode(['success' => false, 'message' => 'Group not found.']);
            http_response_code(404); exit();
        }
        echo json_encode(['success' => true, 'data' => $row]);
    } else {
        $stmt = $pdo->prepare(
            "SELECT g.*, s.scheme_name, s.chit_amount, $memberCountSub AS member_count
             FROM chit_groups g
             JOIN chit_schemes s ON g.scheme_id = s.id
             WHERE g.company_id = ?
             ORDER BY g.created_at DESC"
        );
        $stmt->execute([$companyId]);
        $rows = $stmt->fetchAll();
        echo json_encode(['success' => true, 'data' => $rows, 'count' => count($rows)]);
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    http_response_code(500);
}
