<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('branch_manager');

$pageTitle = 'Loan Management';
$pdo = getDB();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $borrowerId = (int) ($_POST['borrower_id'] ?? 0);
    $loanAmount = round((float) ($_POST['loan_amount'] ?? 0), 2);
    $totalRepayable = round((float) ($_POST['total_repayable'] ?? 0), 2);
    $instalmentAmount = round((float) ($_POST['instalment_amount'] ?? 0), 2);
    $startDate = trim($_POST['start_date'] ?? date('Y-m-d'));
    $dueDate = trim($_POST['due_date'] ?? '');

    if ($borrowerId <= 0 || $loanAmount <= 0 || $totalRepayable < $loanAmount || $instalmentAmount <= 0 || $dueDate === '') {
        $error = 'Please provide valid loan terms. Total repayable must be at least the loan amount.';
    } else {
        $bStmt = $pdo->prepare('SELECT assigned_officer_id FROM borrowers WHERE id = ?');
        $bStmt->execute([$borrowerId]);
        $officerId = (int) $bStmt->fetchColumn();

        if ($officerId <= 0) {
            $error = 'Selected borrower not found.';
        } else {
            do {
                $loanCode = 'LN-' . date('Y') . '-' . random_int(100, 9999);
                $chk = $pdo->prepare('SELECT id FROM loans WHERE loan_code = ? LIMIT 1');
                $chk->execute([$loanCode]);
            } while ($chk->fetch());
            $nextDue = date('Y-m-d', strtotime($startDate . ' +7 days'));
            $stmt = $pdo->prepare('
                INSERT INTO loans (loan_code, borrower_id, officer_id, loan_amount, total_repayable, instalment_amount, total_paid, remaining_balance, start_date, due_date, next_due_date, status)
                VALUES (?, ?, ?, ?, ?, ?, 0.00, ?, ?, ?, ?, "active")
            ');
            $stmt->execute([$loanCode, $borrowerId, $officerId, $loanAmount, $totalRepayable, $instalmentAmount, $totalRepayable, $startDate, $dueDate, $nextDue]);
            $message = "Loan {$loanCode} created successfully.";
        }
    }
}

$statusFilter = $_GET['status'] ?? '';
$sql = "
    SELECT l.*, b.full_name AS borrower_name, b.borrower_code, u.full_name AS officer_name
    FROM loans l
    JOIN borrowers b ON l.borrower_id = b.id
    JOIN users u ON l.officer_id = u.id
    WHERE 1=1
";
$params = [];
if (in_array($statusFilter, ['active', 'completed', 'overdue'], true)) {
    $sql .= " AND l.status = ?";
    $params[] = $statusFilter;
}
$sql .= " ORDER BY l.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$loans = $stmt->fetchAll();

$borrowers = $pdo->query("SELECT id, borrower_code, full_name FROM borrowers WHERE status = 'active' ORDER BY full_name")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<?php if ($message): ?>
    <div class="alert alert-success alert-dismissible fade show"><?= e($message) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show"><?= e($error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="btn-group" role="group">
        <a href="loans.php" class="btn btn-sm <?= $statusFilter === '' ? 'btn-navy' : 'btn-outline-secondary' ?>">All</a>
        <a href="loans.php?status=active" class="btn btn-sm <?= $statusFilter === 'active' ? 'btn-navy' : 'btn-outline-secondary' ?>">Active</a>
        <a href="loans.php?status=overdue" class="btn btn-sm <?= $statusFilter === 'overdue' ? 'btn-danger' : 'btn-outline-danger' ?>">Overdue</a>
        <a href="loans.php?status=completed" class="btn btn-sm <?= $statusFilter === 'completed' ? 'btn-success' : 'btn-outline-success' ?>">Completed</a>
    </div>
    <button class="btn btn-navy btn-sm" data-bs-toggle="modal" data-bs-target="#createLoanModal">
        <i class="bi bi-plus-circle me-1"></i> Create Loan
    </button>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Loan Code</th>
                    <th>Borrower</th>
                    <th>Officer</th>
                    <th>Principal</th>
                    <th>Repayable</th>
                    <th>Total Paid</th>
                    <th>Remaining</th>
                    <th>Next Due</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($loans as $l): ?>
                <tr>
                    <td class="fw-semibold"><?= e($l['loan_code']) ?></td>
                    <td><?= e($l['borrower_name']) ?> <small class="text-muted">(<?= e($l['borrower_code']) ?>)</small></td>
                    <td><?= e($l['officer_name']) ?></td>
                    <td><?= formatMoney($l['loan_amount']) ?></td>
                    <td><?= formatMoney($l['total_repayable']) ?></td>
                    <td class="text-success fw-medium"><?= formatMoney($l['total_paid']) ?></td>
                    <td class="fw-bold"><?= formatMoney($l['remaining_balance']) ?></td>
                    <td><?= e($l['next_due_date'] ?? '-') ?></td>
                    <td>
                        <?php
                        $badge = match ($l['status']) {
                            'completed' => 'bg-success',
                            'overdue' => 'bg-danger',
                            default => 'bg-primary',
                        };
                        ?>
                        <span class="badge <?= $badge ?> text-capitalize"><?= e($l['status']) ?></span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create Loan Modal -->
<div class="modal fade" id="createLoanModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <div class="modal-header"><h5 class="modal-title">Create New Loan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Borrower</label>
                    <select name="borrower_id" class="form-select" required>
                        <?php foreach ($borrowers as $b): ?>
                            <option value="<?= (int) $b['id'] ?>"><?= e($b['borrower_code'] . ' - ' . $b['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label small fw-semibold">Loan Amount (BDT)</label><input type="number" step="0.01" min="100" name="loan_amount" class="form-control" required></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Total Repayable (BDT)</label><input type="number" step="0.01" min="100" name="total_repayable" class="form-control" required></div>
                </div>
                <div class="mb-3"><label class="form-label small fw-semibold">Instalment Amount (BDT)</label><input type="number" step="0.01" min="10" name="instalment_amount" class="form-control" required></div>
                <div class="row g-2">
                    <div class="col-6"><label class="form-label small fw-semibold">Start Date</label><input type="date" name="start_date" value="<?= date('Y-m-d') ?>" class="form-control" required></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Final Due Date</label><input type="date" name="due_date" value="<?= date('Y-m-d', strtotime('+5 months')) ?>" class="form-control" required></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-navy">Create Loan</button></div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
