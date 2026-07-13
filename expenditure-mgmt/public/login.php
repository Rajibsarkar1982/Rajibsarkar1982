<?php
require_once __DIR__ . '/../includes/bootstrap.php';

// If already logged in, go to dashboard
if ($auth->check()) {
    redirect(BASE_URL . '/dashboard.php');
}

$error = null;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Invalid session. Please try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        if ($email === '' || $password === '') {
            $error = 'Please enter your email and password.';
        } else {
            $result = $auth->login($email, $password);
            if ($result['success']) {
                flash('login', 'Welcome back, ' . $result['user']['name'] . '!', 'success');
                redirect(BASE_URL . '/dashboard.php');
            }
            $error = $result['message'];
        }
    }
}

$pageTitle = 'Sign in';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> · <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="auth-body">
<div class="auth-shell">
    <div class="auth-brand-panel">
        <div class="brand-lockup">
            <span class="brand-mark lg"><i class="bi bi-wallet2"></i></span>
            <div>
                <h1 class="brand-title">DEMS</h1>
                <p class="brand-tag">Daily Expenditure Management System</p>
            </div>
        </div>
        <ul class="feature-list">
            <li><i class="bi bi-check2-circle"></i> Track every expenditure by head</li>
            <li><i class="bi bi-check2-circle"></i> Admin approvals with bill preview</li>
            <li><i class="bi bi-check2-circle"></i> Payment status and reporting</li>
            <li><i class="bi bi-check2-circle"></i> Statement-style bill printing</li>
        </ul>
        <div class="auth-footnote">
            <p class="mb-0">Secure JWT authentication · MySQL-backed · Mobile-ready</p>
        </div>
    </div>

    <div class="auth-form-panel">
        <div class="auth-card">
            <h2 class="mb-1">Welcome back</h2>
            <p class="text-muted mb-4">Sign in to continue to your workspace.</p>

            <?php if ($error): ?>
                <div class="alert alert-danger" data-testid="login-error"><i class="bi bi-exclamation-triangle me-2"></i><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control form-control-lg" value="<?= e($email) ?>"
                           required autofocus data-testid="login-email-input" placeholder="you@company.com">
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <div class="input-group input-group-lg">
                        <input type="password" name="password" id="pw" class="form-control"
                               required data-testid="login-password-input" placeholder="••••••••">
                        <button class="btn btn-outline-secondary" type="button" onclick="togglePw()" data-testid="toggle-password">
                            <i class="bi bi-eye" id="pwIcon"></i>
                        </button>
                    </div>
                </div>
                <button class="btn btn-primary btn-lg w-100" type="submit" data-testid="login-submit-btn">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Sign in
                </button>
            </form>

            <div class="credentials-hint mt-4">
                <p class="mb-1"><strong>Seed accounts (change after first login):</strong></p>
                <div class="row g-2 small">
                    <div class="col-6">
                        <div class="cred-box">
                            <span class="cred-role">Admin</span>
                            <code>admin@expense.com</code><br>
                            <code>Admin@123</code>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="cred-box">
                            <span class="cred-role">Operator</span>
                            <code>operator@expense.com</code><br>
                            <code>Operator@123</code>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
function togglePw() {
    var p = document.getElementById('pw');
    var i = document.getElementById('pwIcon');
    if (p.type === 'password') { p.type = 'text';  i.className = 'bi bi-eye-slash'; }
    else                       { p.type = 'password'; i.className = 'bi bi-eye'; }
}
</script>
</body>
</html>
