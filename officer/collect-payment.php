<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('field_officer');

$pageTitle = 'Collect Instalment';
$pdo = getDB();
$officerId = (int) $_SESSION['user_id'];
$preselectedLoanId = (int) ($_GET['loan_id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT l.id AS loan_id, l.loan_code, l.instalment_amount, l.remaining_balance,
           b.id AS borrower_id, b.borrower_code, b.full_name, b.phone
    FROM loans l
    JOIN borrowers b ON l.borrower_id = b.id
    WHERE l.officer_id = ? AND l.status IN ('active', 'overdue')
    ORDER BY b.full_name ASC
");
$stmt->execute([$officerId]);
$activeLoans = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-semibold mb-0">Instalment Collection Form</h6>
                <span class="badge bg-light text-dark border" id="collectionModeBadge">Auto-Detect Mode</span>
            </div>
            <div class="card-body">
                <form id="collectPaymentForm">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold" for="loanSelect">Select Borrower &amp; Loan</label>
                        <select class="form-select" id="loanSelect" required>
                            <option value="">-- Choose Borrower --</option>
                            <?php foreach ($activeLoans as $al): ?>
                                <option value="<?= (int) $al['loan_id'] ?>"
                                    data-borrower-id="<?= (int) $al['borrower_id'] ?>"
                                    data-borrower-name="<?= e($al['full_name']) ?>"
                                    data-loan-code="<?= e($al['loan_code']) ?>"
                                    data-instalment="<?= e($al['instalment_amount']) ?>"
                                    data-remaining="<?= e($al['remaining_balance']) ?>"
                                    <?= $preselectedLoanId === (int) $al['loan_id'] ? 'selected' : '' ?>>
                                    <?= e($al['borrower_code'] . ' - ' . $al['full_name'] . ' (' . $al['loan_code'] . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div id="loanSummaryBox" class="alert alert-light border d-none mb-3">
                        <div class="row text-center">
                            <div class="col-6 border-end">
                                <small class="text-muted d-block">Standard Instalment</small>
                                <strong class="text-navy" id="summaryInstalment">BDT 0.00</strong>
                            </div>
                            <div class="col-6">
                                <small class="text-muted d-block">Remaining Balance</small>
                                <strong class="text-danger" id="summaryRemaining">BDT 0.00</strong>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold" for="paymentAmount">Payment Amount (BDT)</label>
                            <input type="number" step="0.01" min="1" class="form-control" id="paymentAmount" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold" for="paymentDate">Payment Date</label>
                            <input type="date" class="form-control" id="paymentDate" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold" for="paymentMethod">Payment Method</label>
                            <select class="form-select" id="paymentMethod">
                                <option value="cash">Cash</option>
                                <option value="mobile_money">Mobile Money (bKash/Nagad)</option>
                                <option value="bank_transfer">Bank Transfer</option>
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold" for="paymentNotes">Notes (Optional)</label>
                            <input type="text" class="form-control" id="paymentNotes" placeholder="Field collection note">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-navy w-100 py-2 fw-semibold" id="submitPaymentBtn">
                        <i class="bi bi-check2-circle me-2"></i>Submit Payment
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h6 class="fw-semibold text-navy mb-2"><i class="bi bi-wifi-off me-2 text-teal"></i>Offline-First Guarantee</h6>
                <p class="small text-muted mb-2">
                    If your device loses internet connectivity in the field, this form automatically saves the payment into <strong>IndexedDB</strong> with a unique UUID and marks it as <strong>Pending</strong>.
                </p>
                <p class="small text-muted mb-0">
                    When internet returns, MicroFinance Pro automatically syncs pending transactions to MySQL without creating duplicates.
                </p>
            </div>
        </div>
        <div id="receiptCard" class="card border-0 shadow-sm d-none border-start border-4 border-success">
            <div class="card-body">
                <h6 class="fw-bold text-success mb-2"><i class="bi bi-receipt me-2"></i>Payment Confirmation</h6>
                <div id="receiptDetails" class="small"></div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
