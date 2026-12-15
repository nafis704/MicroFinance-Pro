<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? '';
?>
<aside id="appSidebar" class="sidebar bg-navy text-white d-flex flex-column flex-shrink-0 p-3">
    <div class="d-flex align-items-center justify-content-between mb-4 px-1">
        <a href="<?= e(BASE_URL) ?>/index.php" class="d-flex align-items-center text-white text-decoration-none gap-2">
            <div class="brand-icon bg-teal rounded-3 d-flex align-items-center justify-content-center">
                <i class="bi bi-bank2 fs-5 text-white"></i>
            </div>
            <div>
                <div class="fw-bold fs-6 lh-1">MicroFinance Pro</div>
                <small class="text-white-50" style="font-size: 0.72rem;">NGO Field System</small>
            </div>
        </a>
        <button class="btn btn-sm btn-outline-light d-lg-none" id="sidebarClose" type="button">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <ul class="nav nav-pills flex-column gap-1 mb-auto">
        <?php if ($role === 'branch_manager'): ?>
            <li class="nav-label text-uppercase text-white-50 small px-2 mt-1 mb-1">Manager Portal</li>
            <li class="nav-item">
                <a href="<?= e(BASE_URL) ?>/admin/dashboard.php" class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
                    <i class="bi bi-speedometer2 me-2"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= e(BASE_URL) ?>/admin/borrowers.php" class="nav-link <?= $currentPage === 'borrowers.php' ? 'active' : '' ?>">
                    <i class="bi bi-people me-2"></i> Borrowers
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= e(BASE_URL) ?>/admin/loans.php" class="nav-link <?= $currentPage === 'loans.php' ? 'active' : '' ?>">
                    <i class="bi bi-cash-coin me-2"></i> Loans
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= e(BASE_URL) ?>/admin/payments.php" class="nav-link <?= $currentPage === 'payments.php' ? 'active' : '' ?>">
                    <i class="bi bi-receipt me-2"></i> Payments
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= e(BASE_URL) ?>/admin/officers.php" class="nav-link <?= $currentPage === 'officers.php' ? 'active' : '' ?>">
                    <i class="bi bi-person-badge me-2"></i> Field Officers
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= e(BASE_URL) ?>/admin/reports.php" class="nav-link <?= $currentPage === 'reports.php' ? 'active' : '' ?>">
                    <i class="bi bi-file-earmark-bar-graph me-2"></i> Reports &amp; Export
                </a>
            </li>
        <?php else: ?>
            <li class="nav-label text-uppercase text-white-50 small px-2 mt-1 mb-1">Field Officer</li>
            <li class="nav-item">
                <a href="<?= e(BASE_URL) ?>/officer/dashboard.php" class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
                    <i class="bi bi-speedometer2 me-2"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= e(BASE_URL) ?>/officer/borrowers.php" class="nav-link <?= $currentPage === 'borrowers.php' ? 'active' : '' ?>">
                    <i class="bi bi-people me-2"></i> My Borrowers
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= e(BASE_URL) ?>/officer/collect-payment.php" class="nav-link <?= $currentPage === 'collect-payment.php' ? 'active' : '' ?>">
                    <i class="bi bi-wallet2 me-2"></i> Collect Instalment
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= e(BASE_URL) ?>/officer/offline-queue.php" class="nav-link <?= $currentPage === 'offline-queue.php' ? 'active' : '' ?>">
                    <i class="bi bi-cloud-arrow-up me-2"></i> Offline Queue
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= e(BASE_URL) ?>/officer/payment-history.php" class="nav-link <?= $currentPage === 'payment-history.php' ? 'active' : '' ?>">
                    <i class="bi bi-clock-history me-2"></i> Payment History
                </a>
            </li>
        <?php endif; ?>
    </ul>

    <div class="mt-auto pt-3 border-top border-white border-opacity-10">
        <a href="<?= e(BASE_URL) ?>/logout.php" class="nav-link text-white-50 hover-white">
            <i class="bi bi-box-arrow-right me-2"></i> Sign Out
        </a>
    </div>
</aside>
