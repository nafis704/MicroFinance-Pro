<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/auth.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$pdo = getDB();

// Daily collections (last 7 days with activity)
$dailyStmt = $pdo->query("
    SELECT payment_date AS label, SUM(amount) AS total
    FROM payments
    GROUP BY payment_date
    ORDER BY payment_date ASC
    LIMIT 14
");
$daily = $dailyStmt->fetchAll();

// Monthly collections
$monthlyStmt = $pdo->query("
    SELECT DATE_FORMAT(payment_date, '%Y-%m') AS label, SUM(amount) AS total
    FROM payments
    GROUP BY DATE_FORMAT(payment_date, '%Y-%m')
    ORDER BY label ASC
    LIMIT 12
");
$monthly = $monthlyStmt->fetchAll();

// Loan status distribution
$statusStmt = $pdo->query("
    SELECT status, COUNT(*) AS count
    FROM loans
    GROUP BY status
");
$statusDist = $statusStmt->fetchAll();

// Field Officer performance
$officerStmt = $pdo->query("
    SELECT u.full_name, COALESCE(SUM(p.amount), 0) AS total_collected
    FROM users u
    LEFT JOIN payments p ON p.officer_id = u.id
    WHERE u.role = 'field_officer'
    GROUP BY u.id, u.full_name
    ORDER BY total_collected DESC
");
$officers = $officerStmt->fetchAll();

echo json_encode([
    'success' => true,
    'daily' => $daily,
    'monthly' => $monthly,
    'statusDistribution' => $statusDist,
    'officerPerformance' => $officers
]);
