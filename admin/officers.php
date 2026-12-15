<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('branch_manager');

$pageTitle = 'Field Officer Performance';
$pdo = getDB();

$officers = $pdo->query("
    SELECT u.id, u.full_name, u.username, u.phone, u.branch_name, u.status,
           COUNT(DISTINCT b.id) AS assigned_borrowers,
           COALESCE(SUM(p.amount), 0) AS total_collected,
           COUNT(p.id) AS total_transactions
    FROM users u
    LEFT JOIN borrowers b ON b.assigned_officer_id = u.id
    LEFT JOIN payments p ON p.officer_id = u.id
    WHERE u.role = 'field_officer'
    GROUP BY u.id, u.full_name, u.username, u.phone, u.branch_name, u.status
    ORDER BY total_collected DESC
")->fetchAll();

$syncLogs = $pdo->query("
    SELECT s.*, u.full_name AS officer_name
    FROM sync_logs s
    JOIN users u ON s.officer_id = u.id
    ORDER BY s.synced_at DESC
    LIMIT 10
")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h6 class="fw-semibold mb-0">Field Officers Overview</h6>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Officer</th>
                    <th>Username</th>
                    <th>Phone</th>
                    <th>Assigned Borrowers</th>
                    <th>Transactions</th>
                    <th>Total Collected</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($officers as $o): ?>
                <tr>
                    <td class="fw-semibold"><?= e($o['full_name']) ?></td>
                    <td><code><?= e($o['username']) ?></code></td>
                    <td><?= e($o['phone']) ?></td>
                    <td><?= (int) $o['assigned_borrowers'] ?></td>
                    <td><?= (int) $o['total_transactions'] ?></td>
                    <td class="fw-bold text-success"><?= formatMoney($o['total_collected']) ?></td>
                    <td><span class="badge bg-success-subtle text-success text-capitalize"><?= e($o['status']) ?></span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h6 class="fw-semibold mb-0">Recent Offline Synchronization Logs</h6>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Officer</th>
                    <th>Transaction UUID</th>
                    <th>Status</th>
                    <th>Details</th>
                    <th>Synced At</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($syncLogs as $log): ?>
                <tr>
                    <td class="fw-medium"><?= e($log['officer_name']) ?></td>
                    <td><code class="small"><?= e($log['transaction_uuid']) ?></code></td>
                    <td>
                        <span class="badge <?= $log['status'] === 'success' ? 'bg-success' : ($log['status'] === 'duplicate' ? 'bg-warning text-dark' : 'bg-danger') ?>">
                            <?= e($log['status']) ?>
                        </span>
                    </td>
                    <td><?= e($log['details']) ?></td>
                    <td><?= e($log['synced_at']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
