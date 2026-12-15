<?php
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirectByRole();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $error = 'Please enter both username and password.';
        } else {
            $pdo = getDB();
            $stmt = $pdo->prepare('SELECT id, full_name, username, password_hash, role, branch_name, status FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && $user['status'] === 'active' && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id']     = (int) $user['id'];
                $_SESSION['full_name']   = $user['full_name'];
                $_SESSION['username']    = $user['username'];
                $_SESSION['role']        = $user['role'];
                $_SESSION['branch_name'] = $user['branch_name'];
                redirectByRole();
            } else {
                $error = 'Invalid username or password.';
            }
        }
    }
}
$csrf = csrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0f2744">
    <title>Sign In | <?= e(APP_NAME) ?></title>
    <link rel="manifest" href="<?= e(BASE_URL) ?>/manifest.json">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="login-page d-flex align-items-center min-vh-100 py-4">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-10 col-xl-9">
            <div class="card border-0 shadow-lg overflow-hidden rounded-4">
                <div class="row g-0">
                    <!-- Left Branding Panel -->
                    <div class="col-md-5 bg-navy text-white p-4 p-lg-5 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-4">
                                <div class="brand-icon bg-teal rounded-3 d-flex align-items-center justify-content-center">
                                    <i class="bi bi-bank2 fs-4 text-white"></i>
                                </div>
                                <div>
                                    <h4 class="mb-0 fw-bold">MicroFinance Pro</h4>
                                    <small class="text-white-50">NGO Field Officer Platform</small>
                                </div>
                            </div>
                            <h5 class="fw-semibold mb-3">Centralized, Offline-First Microfinance Management</h5>
                            <p class="text-white-50 small mb-4">
                                Collect borrower instalments in remote areas even without internet, and automatically sync transactions when connectivity returns.
                            </p>
                            <ul class="list-unstyled small text-white-50 d-flex flex-column gap-2">
                                <li><i class="bi bi-check-circle-fill text-teal me-2"></i>Offline-First IndexedDB Queue</li>
                                <li><i class="bi bi-check-circle-fill text-teal me-2"></i>Duplicate-Safe Auto Sync</li>
                                <li><i class="bi bi-check-circle-fill text-teal me-2"></i>Real-Time Branch Analytics</li>
                            </ul>
                        </div>
                        <div class="pt-4 border-top border-white border-opacity-10 small text-white-50">
                            CSE 315 &bull; Software Engineering &bull; Group 08
                        </div>
                    </div>

                    <!-- Right Login Form -->
                    <div class="col-md-7 bg-white p-4 p-lg-5">
                        <h4 class="fw-bold text-navy mb-1">Welcome Back</h4>
                        <p class="text-muted small mb-4">Sign in with your Branch Manager or Field Officer account.</p>

                        <?php if ($error): ?>
                            <div class="alert alert-danger py-2 small" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= e($error) ?>
                            </div>
                        <?php endif; ?>
                        <?php if (isset($_GET['logged_out'])): ?>
                            <div class="alert alert-success py-2 small" role="alert">
                                <i class="bi bi-check-circle-fill me-2"></i>You have been signed out safely.
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="" autocomplete="off">
                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold" for="username">Username</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                                    <input type="text" class="form-control" id="username" name="username" placeholder="Enter username" required autofocus>
                                </div>
                            </div>
                            <div class="mb-4">
                                <label class="form-label small fw-semibold" for="password">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                                    <input type="password" class="form-control" id="password" name="password" placeholder="Enter password" required>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-navy w-100 py-2 fw-semibold">
                                <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                            </button>
                        </form>

                        <div class="mt-4 pt-3 border-top">
                            <div class="small fw-semibold text-muted mb-2">Demo Accounts (Password: <code>password</code>)</div>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-sm btn-outline-secondary demo-fill" data-user="manager1" data-pass="password">
                                    <i class="bi bi-shield-lock me-1"></i>Branch Manager (manager1)
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-teal demo-fill" data-user="officer1" data-pass="password">
                                    <i class="bi bi-person-badge me-1"></i>Field Officer (officer1)
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
document.querySelectorAll('.demo-fill').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('username').value = btn.dataset.user;
        document.getElementById('password').value = btn.dataset.pass;
    });
});
</script>
</body>
</html>
