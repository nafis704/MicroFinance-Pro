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

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$loanId = (int) ($input['loan_id'] ?? 0);
$amount = round((float) ($input['amount'] ?? 0), 2);
$paymentDate = trim($input['payment_date'] ?? date('Y-m-d'));
$paymentMethod = in_array($input['payment_method'] ?? 'cash', ['cash', 'mobile_money', 'bank_transfer'], true)
    ? $input['payment_method']
    : 'cash';
$notes = trim($input['notes'] ?? '');
$uuid = trim($input['transaction_uuid'] ?? '');

if ($uuid === '') {
    $uuid = sprintf(
        '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff), mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000,
        mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );
}

$dt = DateTime::createFromFormat('Y-m-d', $paymentDate);
$isValidDate = $dt && $dt->format('Y-m-d') === $paymentDate;
$isValidUuid = (bool) preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $uuid);

if ($loanId <= 0 || $amount <= 0 || !$isValidDate || !$isValidUuid) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Valid loan, positive amount, valid date (YYYY-MM-DD), and UUID are required.']);
    exit;
}

$pdo = getDB();
$officerId = (int) $_SESSION['user_id'];
$role = $_SESSION['role'];

try {
    $pdo->beginTransaction();

    // Duplicate UUID check
    $dupStmt = $pdo->prepare('SELECT id, receipt_number FROM payments WHERE transaction_uuid = ? LIMIT 1');
    $dupStmt->execute([$uuid]);
    if ($existing = $dupStmt->fetch()) {
        $pdo->rollBack();
        echo json_encode([
            'success' => true,
            'duplicate' => true,
            'receipt_number' => $existing['receipt_number'],
            'message' => 'Transaction already recorded.'
        ]);
        exit;
    }

    // Lock loan row
    $loanStmt = $pdo->prepare('
        SELECT l.*, b.full_name AS borrower_name, b.phone AS borrower_phone
        FROM loans l
        JOIN borrowers b ON l.borrower_id = b.id
        WHERE l.id = ? FOR UPDATE
    ');
    $loanStmt->execute([$loanId]);
    $loan = $loanStmt->fetch();

    if (!$loan) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Loan not found.']);
        exit;
    }

    if ($role === 'field_officer' && (int) $loan['officer_id'] !== $officerId) {
        $pdo->rollBack();
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'You are not assigned to this borrower.']);
        exit;
    }

    $remaining = (float) $loan['remaining_balance'];
    if ($remaining <= 0 || $loan['status'] === 'completed') {
        $pdo->rollBack();
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'This loan is already fully paid.']);
        exit;
    }

    if ($amount > $remaining) {
        $pdo->rollBack();
        http_response_code(422);
        echo json_encode([
            'success' => false,
            'message' => 'Payment amount exceeds remaining balance of BDT ' . number_format($remaining, 2)
        ]);
        exit;
    }

    $receiptNumber = 'RCP-' . date('Ymd', strtotime($paymentDate)) . '-' . strtoupper(substr(str_replace('-', '', $uuid), 0, 6));

    $insertStmt = $pdo->prepare('
        INSERT INTO payments (transaction_uuid, receipt_number, loan_id, borrower_id, officer_id, amount, payment_date, payment_method, sync_status, is_offline, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, "synced", 0, ?)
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
        $notes ?: 'Online instalment collection'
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

    // Simulated SMS notification
    $notifStmt = $pdo->prepare('
        INSERT INTO notifications (user_id, borrower_id, type, channel, title, message)
        VALUES (?, ?, "payment_confirmation", "sms_simulated", ?, ?)
    ');
    $notifStmt->execute([
        $officerId,
        $loan['borrower_id'],
        'SMS Confirmation Sent (Simulated)',
        sprintf(
            'Dear %s, your instalment of BDT %s (Receipt: %s) has been received. Remaining balance: BDT %s.',
            $loan['borrower_name'],
            number_format($amount, 2),
            $receiptNumber,
            number_format($newRemaining, 2)
        )
    ]);

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'receipt_number' => $receiptNumber,
        'transaction_uuid' => $uuid,
        'new_remaining_balance' => $newRemaining,
        'loan_status' => $newStatus,
        'message' => 'Payment recorded successfully.'
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Payment error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to process payment.']);
}
