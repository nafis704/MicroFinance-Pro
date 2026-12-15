<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('field_officer');

$pageTitle = 'My Payment History';
$pdo = getDB();
$officerId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT p.*, b.full_name AS borrower_name, l.loan_code
    FROM payments p
    JOIN borrowers b ON p.borrower_id = b.id
    JOIN loans l ON p.loan_id = l.id
    WHERE p.officer_id = ?
    ORDER BY p.payment_date DESC, p.id DESC
");
$stmt->execute([$officerId]);
$payments = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Receipt #</th>
                    <th>Borrower</th>
                    <th>Loan</th>
                    <th>Amount</th>
                    <th>Date</th>
                    <th>Method</th>
                    <th>Mode</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($payments)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No payments recorded yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($payments as $p): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($p['receipt_number']) ?></td>
                        <td><?= e($p['borrower_name']) ?></td>
                        <td><?= e($p['loan_code']) ?></td>
                        <td class="fw-bold text-success"><?= formatMoney($p['amount']) ?></td>
                        <td><?= e($p['payment_date']) ?></td>
                        <td class="text-capitalize"><?= e(str_replace('_', ' ', $p['payment_method'])) ?></td>
                        <td>
                            <?php if ($p['is_offline']): ?>
                                <span class="badge bg-info-subtle text-info">Offline Synced</span>
                            <?php else: ?>
                                <span class="badge bg-success-subtle text-success">Online</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
