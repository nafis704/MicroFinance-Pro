<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('branch_manager');

$pageTitle = 'Reports & Export';
$pdo = getDB();

$type = $_GET['type'] ?? 'collection';
$fromDate = $_GET['from'] ?? date('Y-m-01');
$toDate = $_GET['to'] ?? date('Y-m-d');

if ($type === 'overdue') {
    $stmt = $pdo->query("
        SELECT l.loan_code, b.borrower_code, b.full_name AS borrower_name, b.phone,
               u.full_name AS officer_name, l.instalment_amount, l.remaining_balance, l.next_due_date
        FROM loans l
        JOIN borrowers b ON l.borrower_id = b.id
        JOIN users u ON l.officer_id = u.id
        WHERE l.status = 'overdue'
        ORDER BY l.next_due_date ASC
    ");
    $rows = $stmt->fetchAll();
} else {
    $stmt = $pdo->prepare("
        SELECT p.receipt_number, p.payment_date, b.borrower_code, b.full_name AS borrower_name,
               l.loan_code, u.full_name AS officer_name, p.amount, p.payment_method,
               IF(p.is_offline = 1, 'Offline Synced', 'Online') AS mode
        FROM payments p
        JOIN borrowers b ON p.borrower_id = b.id
        JOIN loans l ON p.loan_id = l.id
        JOIN users u ON p.officer_id = u.id
        WHERE p.payment_date BETWEEN ? AND ?
        ORDER BY p.payment_date DESC
    ");
    $stmt->execute([$fromDate, $toDate]);
    $rows = $stmt->fetchAll();
}

// CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="microfinance_' . $type . '_report_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    if (!empty($rows)) {
        fputcsv($out, array_keys($rows[0]));
        foreach ($rows as $row) {
            fputcsv($out, $row);
        }
    }
    fclose($out);
    exit;
}

include __DIR__ . '/../includes/header.php';
?>

<div class="card border-0 shadow-sm mb-3 d-print-none">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Report Type</label>
                <select name="type" class="form-select">
                    <option value="collection" <?= $type === 'collection' ? 'selected' : '' ?>>Collection Report</option>
                    <option value="overdue" <?= $type === 'overdue' ? 'selected' : '' ?>>Overdue Loans Report</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">From Date</label>
                <input type="date" name="from" class="form-control" value="<?= e($fromDate) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">To Date</label>
                <input type="date" name="to" class="form-control" value="<?= e($toDate) ?>">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-navy flex-grow-1">Generate</button>
                <a href="?type=<?= e($type) ?>&from=<?= e($fromDate) ?>&to=<?= e($toDate) ?>&export=csv" class="btn btn-outline-success" title="Export CSV">
                    <i class="bi bi-file-earmark-spreadsheet"></i>
                </a>
                <button type="button" onclick="window.print()" class="btn btn-outline-secondary" title="Print Report">
                    <i class="bi bi-printer"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h6 class="fw-semibold mb-0">
            <?= $type === 'overdue' ? 'Overdue Loans Report' : 'Collection Report (' . e($fromDate) . ' to ' . e($toDate) . ')' ?>
        </h6>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <?php if ($type === 'overdue'): ?>
                    <tr>
                        <th>Loan Code</th>
                        <th>Borrower</th>
                        <th>Phone</th>
                        <th>Officer</th>
                        <th>Instalment</th>
                        <th>Remaining Balance</th>
                        <th>Due Date</th>
                    </tr>
                <?php else: ?>
                    <tr>
                        <th>Receipt #</th>
                        <th>Date</th>
                        <th>Borrower</th>
                        <th>Loan Code</th>
                        <th>Officer</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Mode</th>
                    </tr>
                <?php endif; ?>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">No records found for the selected criteria.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                        <?php if ($type === 'overdue'): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($r['loan_code']) ?></td>
                                <td><?= e($r['borrower_name']) ?></td>
                                <td><?= e($r['phone']) ?></td>
                                <td><?= e($r['officer_name']) ?></td>
                                <td><?= formatMoney($r['instalment_amount']) ?></td>
                                <td class="fw-bold text-danger"><?= formatMoney($r['remaining_balance']) ?></td>
                                <td class="text-danger"><?= e($r['next_due_date']) ?></td>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <td class="fw-semibold"><?= e($r['receipt_number']) ?></td>
                                <td><?= e($r['payment_date']) ?></td>
                                <td><?= e($r['borrower_name']) ?></td>
                                <td><?= e($r['loan_code']) ?></td>
                                <td><?= e($r['officer_name']) ?></td>
                                <td class="fw-bold text-success"><?= formatMoney($r['amount']) ?></td>
                                <td class="text-capitalize"><?= e(str_replace('_', ' ', $r['payment_method'])) ?></td>
                                <td><?= e($r['mode']) ?></td>
                            </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
