<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('branch_manager');

$pageTitle = 'Branch Manager Dashboard';
$pdo = getDB();

// Real-time KPIs from MySQL
$totalBorrowers = (int) $pdo->query("SELECT COUNT(*) FROM borrowers WHERE status = 'active'")->fetchColumn();
$totalLoans = (int) $pdo->query("SELECT COUNT(*) FROM loans")->fetchColumn();
$totalCollections = (float) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments")->fetchColumn();
$outstandingBalance = (float) $pdo->query("SELECT COALESCE(SUM(remaining_balance), 0) FROM loans WHERE status IN ('active', 'overdue')")->fetchColumn();
$overdueAccounts = (int) $pdo->query("SELECT COUNT(*) FROM loans WHERE status = 'overdue'")->fetchColumn();
$offlineSyncedCount = (int) $pdo->query("SELECT COUNT(*) FROM payments WHERE is_offline = 1 AND sync_status = 'synced'")->fetchColumn();

$recentPayments = $pdo->query("
    SELECT p.*, b.full_name AS borrower_name, b.borrower_code, u.full_name AS officer_name
    FROM payments p
    JOIN borrowers b ON p.borrower_id = b.id
    JOIN users u ON p.officer_id = u.id
    ORDER BY p.created_at DESC
    LIMIT 6
")->fetchAll();

$overdueLoans = $pdo->query("
    SELECT l.*, b.full_name AS borrower_name, b.phone, u.full_name AS officer_name
    FROM loans l
    JOIN borrowers b ON l.borrower_id = b.id
    JOIN users u ON l.officer_id = u.id
    WHERE l.status = 'overdue'
    ORDER BY l.next_due_date ASC
    LIMIT 6
")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-2">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-medium">Total Borrowers</span>
                    <span class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-people"></i></span>
                </div>
                <h4 class="fw-bold mb-0"><?= $totalBorrowers ?></h4>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-medium">Total Loans</span>
                    <span class="stat-icon bg-info-subtle text-info"><i class="bi bi-cash-stack"></i></span>
                </div>
                <h4 class="fw-bold mb-0"><?= $totalLoans ?></h4>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-medium">Total Collections</span>
                    <span class="stat-icon bg-success-subtle text-success"><i class="bi bi-graph-up-arrow"></i></span>
                </div>
                <h5 class="fw-bold mb-0 text-success"><?= formatMoney($totalCollections) ?></h5>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-medium">Outstanding</span>
                    <span class="stat-icon bg-warning-subtle text-warning"><i class="bi bi-hourglass-split"></i></span>
                </div>
                <h5 class="fw-bold mb-0 text-warning-emphasis"><?= formatMoney($outstandingBalance) ?></h5>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-medium">Overdue Loans</span>
                    <span class="stat-icon bg-danger-subtle text-danger"><i class="bi bi-exclamation-octagon"></i></span>
                </div>
                <h4 class="fw-bold mb-0 text-danger"><?= $overdueAccounts ?></h4>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-medium">Offline Synced</span>
                    <span class="stat-icon bg-teal-subtle text-teal"><i class="bi bi-cloud-check"></i></span>
                </div>
                <h4 class="fw-bold mb-0"><?= $offlineSyncedCount ?></h4>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-3 pb-0">
                <h6 class="fw-semibold mb-0">Daily Collection Trend</h6>
            </div>
            <div class="card-body">
                <canvas id="dailyCollectionChart" height="140"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-3 pb-0">
                <h6 class="fw-semibold mb-0">Monthly Collection Summary</h6>
            </div>
            <div class="card-body">
                <canvas id="monthlyCollectionChart" height="140"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-3 pb-0">
                <h6 class="fw-semibold mb-0">Loan Status Distribution</h6>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <canvas id="statusDistributionChart" height="180"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-3 pb-0">
                <h6 class="fw-semibold mb-0">Field Officer Performance</h6>
            </div>
            <div class="card-body">
                <canvas id="officerPerformanceChart" height="160"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Recent Transactions & Overdue Borrowers -->
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h6 class="fw-semibold mb-0">Recent Transactions</h6>
                <a href="<?= e(BASE_URL) ?>/admin/payments.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Receipt</th>
                            <th>Borrower</th>
                            <th>Officer</th>
                            <th>Amount</th>
                            <th>Date</th>
                            <th>Mode</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentPayments as $p): ?>
                        <tr>
                            <td class="fw-medium"><?= e($p['receipt_number']) ?></td>
                            <td><?= e($p['borrower_name']) ?></td>
                            <td><?= e($p['officer_name']) ?></td>
                            <td class="fw-semibold text-success"><?= formatMoney($p['amount']) ?></td>
                            <td><?= e($p['payment_date']) ?></td>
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
    </div>
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h6 class="fw-semibold mb-0 text-danger">Overdue Accounts</h6>
                <a href="<?= e(BASE_URL) ?>/admin/reports.php?type=overdue" class="btn btn-sm btn-outline-danger">Overdue Report</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Borrower</th>
                            <th>Due Date</th>
                            <th>Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($overdueLoans)): ?>
                            <tr><td colspan="3" class="text-center text-muted py-3">No overdue accounts.</td></tr>
                        <?php else: ?>
                            <?php foreach ($overdueLoans as $ol): ?>
                            <tr>
                                <td>
                                    <div class="fw-medium"><?= e($ol['borrower_name']) ?></div>
                                    <small class="text-muted"><?= e($ol['officer_name']) ?></small>
                                </td>
                                <td class="text-danger fw-medium"><?= e($ol['next_due_date']) ?></td>
                                <td class="fw-semibold"><?= formatMoney($ol['remaining_balance']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
