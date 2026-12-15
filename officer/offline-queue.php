<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('field_officer');

$pageTitle = 'Offline Synchronization Queue';
include __DIR__ . '/../includes/header.php';
?>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h6 class="fw-semibold mb-1">Local IndexedDB Payment Queue</h6>
            <small class="text-muted">Transactions saved offline are stored securely in your browser until confirmed by the server.</small>
        </div>
        <button type="button" id="syncNowQueueBtn" class="btn btn-navy">
            <i class="bi bi-arrow-repeat me-1"></i> Sync All Pending Now
        </button>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>UUID</th>
                    <th>Borrower</th>
                    <th>Loan</th>
                    <th>Amount</th>
                    <th>Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="offlineQueueTableBody">
                <tr><td colspan="6" class="text-center text-muted py-4">Loading local queue...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
