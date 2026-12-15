<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('branch_manager');

$pageTitle = 'Borrower Management';
$pdo = getDB();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token.';
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'add' || $action === 'edit') {
            $fullName = trim($_POST['full_name'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $officerId = (int) ($_POST['assigned_officer_id'] ?? 0);
            $status = in_array($_POST['status'] ?? 'active', ['active', 'inactive'], true) ? $_POST['status'] : 'active';

            if ($fullName === '' || $phone === '' || $address === '' || $officerId <= 0) {
                $error = 'All borrower fields are required.';
            } elseif ($action === 'add') {
                do {
                    $code = 'BRW-' . random_int(1016, 99999);
                    $chk = $pdo->prepare('SELECT id FROM borrowers WHERE borrower_code = ? LIMIT 1');
                    $chk->execute([$code]);
                } while ($chk->fetch());
                $stmt = $pdo->prepare('INSERT INTO borrowers (borrower_code, full_name, phone, address, assigned_officer_id, status) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$code, $fullName, $phone, $address, $officerId, $status]);
                $message = 'Borrower added successfully.';
            } else {
                $id = (int) ($_POST['id'] ?? 0);
                $stmt = $pdo->prepare('UPDATE borrowers SET full_name = ?, phone = ?, address = ?, assigned_officer_id = ?, status = ? WHERE id = ?');
                $stmt->execute([$fullName, $phone, $address, $officerId, $status, $id]);
                $message = 'Borrower updated successfully.';
            }
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $loanChk = $pdo->prepare('SELECT COUNT(*) FROM loans WHERE borrower_id = ?');
            $loanChk->execute([$id]);
            $hasLoans = (int) $loanChk->fetchColumn() > 0;

            $payChk = $pdo->prepare('SELECT COUNT(*) FROM payments WHERE borrower_id = ?');
            $payChk->execute([$id]);
            $hasPayments = (int) $payChk->fetchColumn() > 0;

            if ($hasLoans || $hasPayments) {
                $stmt = $pdo->prepare('UPDATE borrowers SET status = "inactive" WHERE id = ?');
                $stmt->execute([$id]);
                $message = 'Borrower has existing financial records and was safely marked inactive (soft-deleted) to preserve loan and payment history.';
            } else {
                $stmt = $pdo->prepare('DELETE FROM borrowers WHERE id = ?');
                $stmt->execute([$id]);
                $message = 'Borrower deleted successfully.';
            }
        }
    }
}

$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$sql = "
    SELECT b.*, u.full_name AS officer_name,
           l.loan_code, l.remaining_balance, l.status AS loan_status
    FROM borrowers b
    LEFT JOIN users u ON b.assigned_officer_id = u.id
    LEFT JOIN loans l ON l.borrower_id = b.id AND l.status IN ('active', 'overdue')
    WHERE 1=1
";
$params = [];
if ($search !== '') {
    $sql .= " AND (b.full_name LIKE ? OR b.borrower_code LIKE ? OR b.phone LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($statusFilter !== '') {
    $sql .= " AND l.status = ?";
    $params[] = $statusFilter;
}
$sql .= " ORDER BY b.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$borrowers = $stmt->fetchAll();

$officers = $pdo->query("SELECT id, full_name FROM users WHERE role = 'field_officer' AND status = 'active' ORDER BY full_name")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<?php if ($message): ?>
    <div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i><?= e($message) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-triangle me-2"></i><?= e($error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <div class="row g-2 align-items-center">
            <div class="col-md-8">
                <form class="row g-2" method="GET">
                    <div class="col-sm-6">
                        <input type="text" name="search" class="form-control" placeholder="Search by name, code, or phone..." value="<?= e($search) ?>">
                    </div>
                    <div class="col-sm-4">
                        <select name="status" class="form-select">
                            <option value="">All Loan Statuses</option>
                            <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="overdue" <?= $statusFilter === 'overdue' ? 'selected' : '' ?>>Overdue</option>
                        </select>
                    </div>
                    <div class="col-sm-2">
                        <button class="btn btn-outline-primary w-100" type="submit">Filter</button>
                    </div>
                </form>
            </div>
            <div class="col-md-4 text-md-end">
                <button class="btn btn-navy" data-bs-toggle="modal" data-bs-target="#addBorrowerModal">
                    <i class="bi bi-person-plus me-1"></i> Add Borrower
                </button>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Code</th>
                    <th>Full Name</th>
                    <th>Phone</th>
                    <th>Address</th>
                    <th>Assigned Officer</th>
                    <th>Active Loan</th>
                    <th>Balance</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($borrowers)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">No borrowers found.</td></tr>
                <?php else: ?>
                    <?php foreach ($borrowers as $b): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($b['borrower_code']) ?></td>
                        <td><?= e($b['full_name']) ?></td>
                        <td><?= e($b['phone']) ?></td>
                        <td><?= e($b['address']) ?></td>
                        <td><?= e($b['officer_name']) ?></td>
                        <td>
                            <?php if ($b['loan_code']): ?>
                                <span class="badge <?= $b['loan_status'] === 'overdue' ? 'bg-danger' : 'bg-primary' ?>"><?= e($b['loan_code']) ?></span>
                            <?php else: ?>
                                <span class="text-muted">None</span>
                            <?php endif; ?>
                        </td>
                        <td class="fw-semibold"><?= $b['remaining_balance'] !== null ? formatMoney($b['remaining_balance']) : '-' ?></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-secondary edit-borrower-btn"
                                data-id="<?= (int) $b['id'] ?>"
                                data-name="<?= e($b['full_name']) ?>"
                                data-phone="<?= e($b['phone']) ?>"
                                data-address="<?= e($b['address']) ?>"
                                data-officer="<?= (int) $b['assigned_officer_id'] ?>"
                                data-status="<?= e($b['status']) ?>"
                                data-bs-toggle="modal" data-bs-target="#editBorrowerModal">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Delete borrower <?= e($b['full_name']) ?>? This will also remove their loans and payments.');">
                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Borrower Modal -->
<div class="modal fade" id="addBorrowerModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="action" value="add">
            <div class="modal-header"><h5 class="modal-title">Add New Borrower</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label small fw-semibold">Full Name</label><input type="text" name="full_name" class="form-control" required></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Phone Number</label><input type="text" name="phone" class="form-control" required></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Address</label><input type="text" name="address" class="form-control" required></div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Assigned Field Officer</label>
                    <select name="assigned_officer_id" class="form-select" required>
                        <?php foreach ($officers as $o): ?>
                            <option value="<?= (int) $o['id'] ?>"><?= e($o['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-navy">Save Borrower</button></div>
        </form>
    </div>
</div>

<!-- Edit Borrower Modal -->
<div class="modal fade" id="editBorrowerModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editBorrowerId">
            <div class="modal-header"><h5 class="modal-title">Edit Borrower</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label small fw-semibold">Full Name</label><input type="text" name="full_name" id="editBorrowerName" class="form-control" required></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Phone Number</label><input type="text" name="phone" id="editBorrowerPhone" class="form-control" required></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Address</label><input type="text" name="address" id="editBorrowerAddress" class="form-control" required></div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Assigned Field Officer</label>
                    <select name="assigned_officer_id" id="editBorrowerOfficer" class="form-select" required>
                        <?php foreach ($officers as $o): ?>
                            <option value="<?= (int) $o['id'] ?>"><?= e($o['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="status" id="editBorrowerStatus" class="form-select">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-navy">Update Borrower</button></div>
        </form>
    </div>
</div>

<script>
document.querySelectorAll('.edit-borrower-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('editBorrowerId').value = btn.dataset.id;
        document.getElementById('editBorrowerName').value = btn.dataset.name;
        document.getElementById('editBorrowerPhone').value = btn.dataset.phone;
        document.getElementById('editBorrowerAddress').value = btn.dataset.address;
        document.getElementById('editBorrowerOfficer').value = btn.dataset.officer;
        document.getElementById('editBorrowerStatus').value = btn.dataset.status;
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
