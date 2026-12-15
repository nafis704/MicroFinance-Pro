<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/auth.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!verifyCsrf()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$transactions = $input['transactions'] ?? [];

if (!is_array($transactions) || empty($transactions)) {
    echo json_encode(['success' => true, 'results' => [], 'message' => 'No transactions to sync.']);
    exit;
}

$pdo = getDB();
$officerId = (int) $_SESSION['user_id'];
$role = $_SESSION['role'];

if ($role !== 'field_officer') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Only authorized field officers can synchronize offline payments.']);
    exit;
}

$results = [];

foreach ($transactions as $tx) {
    $uuid = trim($tx['transaction_uuid'] ?? '');
    $loanId = (int) ($tx['loan_id'] ?? 0);
    $amount = round((float) ($tx['amount'] ?? 0), 2);
    $paymentDate = trim($tx['payment_date'] ?? date('Y-m-d'));
    $paymentMethod = in_array($tx['payment_method'] ?? 'cash', ['cash', 'mobile_money', 'bank_transfer'], true)
        ? $tx['payment_method']
        : 'cash';
    $notes = trim($tx['notes'] ?? 'Collected offline');

    $isValidUuid = (bool) preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $uuid);
    $dt = DateTime::createFromFormat('Y-m-d', $paymentDate);
    $isValidDate = $dt && $dt->format('Y-m-d') === $paymentDate;

    if (!$isValidUuid || !$isValidDate || $loanId <= 0 || $amount <= 0) {
        $results[] = [
            'transaction_uuid' => $uuid,
            'status' => 'failed',
            'message' => 'Invalid transaction UUID, payment date, loan, or amount.'
        ];
        continue;
    }

    try {
        $pdo->beginTransaction();

        // 1. Server-side duplicate prevention
        $dupStmt = $pdo->prepare('SELECT receipt_number FROM payments WHERE transaction_uuid = ? LIMIT 1');
        $dupStmt->execute([$uuid]);
        if ($existing = $dupStmt->fetch()) {
            $logStmt = $pdo->prepare('INSERT INTO sync_logs (officer_id, transaction_uuid, action, status, details) VALUES (?, ?, "offline_payment_sync", "duplicate", ?)');
            $logStmt->execute([$officerId, $uuid, 'Duplicate UUID skipped: ' . $existing['receipt_number']]);
            $pdo->commit();

            $results[] = [
                'transaction_uuid' => $uuid,
                'status' => 'synced',
                'duplicate' => true,
                'receipt_number' => $existing['receipt_number'],
                'message' => 'Already synced previously.'
            ];
            continue;
        }

        // 2. Lock loan
        $loanStmt = $pdo->prepare('
            SELECT l.*, b.full_name AS borrower_name
            FROM loans l
            JOIN borrowers b ON l.borrower_id = b.id
            WHERE l.id = ? FOR UPDATE
        ');
        $loanStmt->execute([$loanId]);
        $loan = $loanStmt->fetch();

        if (!$loan) {
            $pdo->rollBack();
            $results[] = [
                'transaction_uuid' => $uuid,
                'status' => 'failed',
                'message' => 'Loan not found.'
            ];
            continue;
        }

        if ((int) $loan['officer_id'] !== $officerId) {
            $pdo->rollBack();
            $logStmt = $pdo->prepare('INSERT INTO sync_logs (officer_id, transaction_uuid, action, status, details) VALUES (?, ?, "offline_payment_sync", "failed", ?)');
            $logStmt->execute([$officerId, $uuid, 'Unauthorized loan ownership']);
            $results[] = [
                'transaction_uuid' => $uuid,
                'status' => 'failed',
                'message' => 'Unauthorized loan assignment.'
            ];
            continue;
        }

        $remaining = (float) $loan['remaining_balance'];
        if ($amount > $remaining) {
            $pdo->rollBack();
            $logStmt = $pdo->prepare('INSERT INTO sync_logs (officer_id, transaction_uuid, action, status, details) VALUES (?, ?, "offline_payment_sync", "failed", ?)');
            $logStmt->execute([$officerId, $uuid, 'Amount exceeds remaining balance']);
            $results[] = [
                'transaction_uuid' => $uuid,
                'status' => 'failed',
                'message' => 'Amount exceeds remaining balance.'
            ];
            continue;
        }

        $receiptNumber = 'RCP-' . date('Ymd', strtotime($paymentDate)) . '-' . strtoupper(substr(str_replace('-', '', $uuid), 0, 6));

        $insertStmt = $pdo->prepare('
            INSERT INTO payments (transaction_uuid, receipt_number, loan_id, borrower_id, officer_id, amount, payment_date, payment_method, sync_status, is_offline, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, "synced", 1, ?)
        ');
        $insertStmt->execute([
            $uuid,
            $receiptNumber,
            $loanId,
            $loan['borrower_id'],
            (int) $loan['officer_id'],
            $amount,
            $paymentDate,
            $paymentMethod,
            $notes
        ]);

        $newTotalPaid = round((float) $loan['total_paid'] + $amount, 2);
        $newRemaining = max(0.00, round((float) $loan['total_repayable'] - $newTotalPaid, 2));
        $newStatus = $newRemaining <= 0 ? 'completed' : 'active';
        $nextDueDate = $newRemaining <= 0 ? null : date('Y-m-d', strtotime($paymentDate . ' +7 days'));

        $updateLoan = $pdo->prepare('
            UPDATE loans
            SET total_paid = ?, remaining_balance = ?, status = ?, next_due_date = ?
            WHERE id = ?
        ');
        $updateLoan->execute([$newTotalPaid, $newRemaining, $newStatus, $nextDueDate, $loanId]);

        $logStmt = $pdo->prepare('INSERT INTO sync_logs (officer_id, transaction_uuid, action, status, details) VALUES (?, ?, "offline_payment_sync", "success", ?)');
        $logStmt->execute([$officerId, $uuid, 'Synced receipt ' . $receiptNumber]);

        $notifStmt = $pdo->prepare('
            INSERT INTO notifications (user_id, borrower_id, type, channel, title, message)
            VALUES (?, ?, "payment_confirmation", "sms_simulated", ?, ?)
        ');
        $notifStmt->execute([
            $officerId,
            $loan['borrower_id'],
            'SMS Confirmation Sent (Simulated)',
            sprintf('Dear %s, your offline instalment of BDT %s (Receipt: %s) has been synced.', $loan['borrower_name'], number_format($amount, 2), $receiptNumber)
        ]);

        $pdo->commit();

        $results[] = [
            'transaction_uuid' => $uuid,
            'status' => 'synced',
            'receipt_number' => $receiptNumber,
            'message' => 'Synced successfully.'
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Sync error: ' . $e->getMessage());
        $results[] = [
            'transaction_uuid' => $uuid,
            'status' => 'failed',
            'message' => 'Server error during sync.'
        ];
    }
}

echo json_encode(['success' => true, 'results' => $results]);
