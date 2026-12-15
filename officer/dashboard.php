<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('field_officer');

$pageTitle = 'Field Officer Dashboard';
$pdo = getDB();
$officerId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT COUNT(*) FROM borrowers WHERE assigned_officer_id = ? AND status = 'active'");
$stmt->execute([$officerId]);
$myBorrowers = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE officer_id = ?");
$stmt->execute([$officerId]);
$myCollections = (float) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COALESCE(SUM(remaining_balance), 0) FROM loans WHERE officer_id = ? AND status IN ('active', 'overdue')");
$stmt->execute([$officerId]);
$myOutstanding = (float) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM loans WHERE officer_id = ? AND status = 'overdue'");
$stmt->execute([$officerId]);
$myOverdue = (int) $stmt->fetchColumn();

$recentStmt = $pdo->prepare("
    SELECT p.*, b.full_name AS borrower_name, l.loan_code
    FROM payments p
    JOIN borrowers b ON p.borrower_id = b.id
    JOIN loans l ON p.loan_id = l.id
    WHERE p.officer_id = ?
    ORDER BY p.created_at DESC
    LIMIT 5
");
$recentStmt->execute([$officerId]);
$recentPayments = $recentStmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-medium">My Borrowers</span>
                    <span class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-people"></i></span>
                </div>
                <h4 class="fw-bold mb-0"><?= $myBorrowers ?></h4>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-medium">My Collections</span>
                    <span class="stat-icon bg-success-subtle text-success"><i class="bi bi-cash-coin"></i></span>
                </div>
                <h5 class="fw-bold mb-0 text-success"><?= formatMoney($myCollections) ?></h5>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-medium">Outstanding Portfolio</span>
                    <span class="stat-icon bg-warning-subtle text-warning"><i class="bi bi-hourglass-split"></i></span>
                </div>
                <h5 class="fw-bold mb-0"><?= formatMoney($myOutstanding) ?></h5>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-medium">Overdue Accounts</span>
                    <span class="stat-icon bg-danger-subtle text-danger"><i class="bi bi-exclamation-triangle"></i></span>
                </div>
                <h4 class="fw-bold mb-0 text-danger"><?= $myOverdue ?></h4>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex flex-column justify-content-between">
                <div>
                    <h6 class="fw-semibold text-navy mb-2">Quick Field Collection</h6>
                    <p class="text-muted small">Record an instalment payment online or save it to the offline IndexedDB queue when connectivity is unavailable.</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= e(BASE_URL) ?>/officer/collect-payment.php" class="btn btn-navy">
                        <i class="bi bi-wallet2 me-1"></i> Collect Instalment
                    </a>
                    <a href="<?= e(BASE_URL) ?>/officer/offline-queue.php" class="btn btn-outline-teal">
                        <i class="bi bi-cloud-arrow-up me-1"></i> View Offline Queue
                    </a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-semibold mb-0">Recent Collections</h6>
                <a href="<?= e(BASE_URL) ?>/officer/payment-history.php" class="small text-decoration-none">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr><th>Receipt</th><th>Borrower</th><th>Amount</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentPayments as $p): ?>
                        <tr>
                            <td class="fw-medium"><?= e($p['receipt_number']) ?></td>
                            <td><?= e($p['borrower_name']) ?></td>
                            <td class="fw-semibold text-success"><?= formatMoney($p['amount']) ?></td>
                            <td><?= e($p['payment_date']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
