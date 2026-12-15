<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/auth.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$pdo = getDB();
$userId = (int) $_SESSION['user_id'];
$role = $_SESSION['role'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $sql = "
        SELECT
            b.id, b.borrower_code, b.full_name, b.phone, b.address, b.assigned_officer_id,
            u.full_name AS officer_name,
            l.id AS loan_id, l.loan_code, l.loan_amount, l.total_repayable,
            l.instalment_amount, l.total_paid, l.remaining_balance,
            l.start_date, l.due_date, l.next_due_date, l.status AS loan_status
        FROM borrowers b
        LEFT JOIN users u ON b.assigned_officer_id = u.id
        LEFT JOIN loans l ON l.borrower_id = b.id AND l.status IN ('active', 'overdue')
        WHERE b.status = 'active'
    ";
    $params = [];
    if ($role === 'field_officer') {
        $sql .= " AND b.assigned_officer_id = ?";
        $params[] = $userId;
    }
    $sql .= " ORDER BY b.full_name ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed']);
