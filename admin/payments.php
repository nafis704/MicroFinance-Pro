<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('branch_manager');

$pageTitle = 'All Payment Transactions';
$pdo = getDB();

$search = trim($_GET['search'] ?? '');
$sql = "
    SELECT p.*, b.full_name AS borrower_name, b.borrower_code, l.loan_code, u.full_name AS officer_name
    FROM payments p
    JOIN borrowers b ON p.borrower_id = b.id
    JOIN loans l ON p.loan_id = l.id
    JOIN users u ON p.officer_id = u.id
    WHERE 1=1
";
$params = [];
if ($search !== '') {
    $sql .= " AND (p.receipt_number LIKE ? OR b.full_name LIKE ? OR l.loan_code LIKE ?)";
    $like = "%$search%";
    $params = [$like, $like, $like];
}
$sql .= " ORDER BY p.payment_date DESC, p.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2">
            <div class="col-md-10">
                <input type="text" name="search" class="form-control" placeholder="Search by receipt number, borrower name, or loan code..." value="<?= e($search) ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-navy w-100">Search</button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Receipt #</th>
                    <th>Loan</th>
                    <th>Borrower</th>
                    <th>Officer</th>
                    <th>Amount</th>
                    <th>Date</th>
                    <th>Method</th>
                    <th>Sync Mode</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($payments as $p): ?>
                <tr>
                    <td class="fw-semibold"><?= e($p['receipt_number']) ?></td>
                    <td><?= e($p['loan_code']) ?></td>
                    <td><?= e($p['borrower_name']) ?></td>
                    <td><?= e($p['officer_name']) ?></td>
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
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
