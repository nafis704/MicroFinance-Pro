<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('field_officer');

$pageTitle = 'My Assigned Borrowers';
$pdo = getDB();
$officerId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT b.*, l.id AS loan_id, l.loan_code, l.instalment_amount, l.remaining_balance, l.next_due_date, l.status AS loan_status
    FROM borrowers b
    LEFT JOIN loans l ON l.borrower_id = b.id AND l.status IN ('active', 'overdue')
    WHERE b.assigned_officer_id = ? AND b.status = 'active'
    ORDER BY b.full_name ASC
");
$stmt->execute([$officerId]);
$borrowers = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Code</th>
                    <th>Borrower</th>
                    <th>Phone</th>
                    <th>Loan</th>
                    <th>Instalment</th>
                    <th>Remaining</th>
                    <th>Next Due</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($borrowers as $b): ?>
                <tr>
                    <td class="fw-semibold"><?= e($b['borrower_code']) ?></td>
                    <td>
                        <div class="fw-medium"><?= e($b['full_name']) ?></div>
                        <small class="text-muted"><?= e($b['address']) ?></small>
                    </td>
                    <td><?= e($b['phone']) ?></td>
                    <td>
                        <?php if ($b['loan_code']): ?>
                            <span class="badge <?= $b['loan_status'] === 'overdue' ? 'bg-danger' : 'bg-primary' ?>"><?= e($b['loan_code']) ?></span>
                        <?php else: ?>
                            <span class="text-muted">No active loan</span>
                        <?php endif; ?>
                    </td>
                    <td><?= $b['instalment_amount'] ? formatMoney($b['instalment_amount']) : '-' ?></td>
                    <td class="fw-bold"><?= $b['remaining_balance'] !== null ? formatMoney($b['remaining_balance']) : '-' ?></td>
                    <td class="<?= $b['loan_status'] === 'overdue' ? 'text-danger fw-semibold' : '' ?>"><?= e($b['next_due_date'] ?? '-') ?></td>
                    <td class="text-end">
                        <?php if ($b['loan_id']): ?>
                            <a href="<?= e(BASE_URL) ?>/officer/collect-payment.php?loan_id=<?= (int) $b['loan_id'] ?>" class="btn btn-sm btn-navy">
                                Collect
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
