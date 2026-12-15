<?php
if (!defined('APP_NAME')) {
    require_once __DIR__ . '/../config/database.php';
}
$user = currentUser();
$pageTitle = $pageTitle ?? APP_NAME;
$csrf = csrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0f2744">
    <meta name="csrf-token" content="<?= e($csrf) ?>">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link rel="manifest" href="<?= e(BASE_URL) ?>/manifest.json">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/css/style.css" rel="stylesheet">
    <script>
        window.APP_CONFIG = {
            baseUrl: <?= json_encode(BASE_URL) ?>,
            userId: <?= json_encode($user['id']) ?>,
            role: <?= json_encode($user['role']) ?>,
            csrfToken: <?= json_encode($csrf) ?>
        };
    </script>
</head>
<body class="bg-light-subtle">
<div class="app-wrapper d-flex">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <div class="main-content flex-grow-1 d-flex flex-column min-vh-100">
        <header class="topbar navbar navbar-expand bg-white border-bottom px-3 px-lg-4 py-2 sticky-top">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" id="sidebarToggle" aria-label="Toggle Menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h1 class="h5 mb-0 fw-semibold text-navy"><?= e($pageTitle) ?></h1>
            </div>
            <div class="ms-auto d-flex align-items-center gap-3">
                <span id="networkStatusBadge" class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-3 py-2">
                    <i class="bi bi-wifi me-1"></i> Online
                </span>
                <button type="button" id="manualSyncBtn" class="btn btn-sm btn-outline-teal d-none d-md-inline-flex align-items-center gap-1" title="Sync Offline Queue">
                    <i class="bi bi-arrow-repeat"></i>
                    <span>Sync</span>
                    <span id="pendingSyncCount" class="badge bg-warning text-dark ms-1 d-none">0</span>
                </button>
                <div class="dropdown">
                    <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle text-dark" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="avatar-circle bg-navy text-white me-2">
                            <?= e(strtoupper(substr($user['full_name'], 0, 1))) ?>
                        </div>
                        <div class="d-none d-sm-block text-start">
                            <div class="fw-semibold small lh-1"><?= e($user['full_name']) ?></div>
                            <small class="text-muted"><?= e($user['role'] === 'branch_manager' ? 'Branch Manager' : 'Field Officer') ?></small>
                        </div>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                        <li><span class="dropdown-item-text small text-muted"><?= e($user['branch_name']) ?></span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="<?= e(BASE_URL) ?>/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </header>
        <main class="p-3 p-lg-4 flex-grow-1">
            <?php if (isset($_GET['error']) && $_GET['error'] === 'unauthorized'): ?>
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <i class="bi bi-shield-exclamation me-2"></i>You do not have permission to access that page.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
