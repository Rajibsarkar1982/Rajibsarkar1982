<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ? LIMIT 1");
    $stmt->execute([$username]);
    $row = $stmt->fetch();
    if ($row && password_verify($password, $row['password_hash'])) {
        $_SESSION['admin_id']       = $row['id'];
        $_SESSION['admin_username'] = $row['username'];
        $_SESSION['admin_role']     = $row['role'];
        header('Location: index.php');
        exit;
    }
    $error = 'Invalid username or password.';
}

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}
$PAGE_TITLE = 'Login';
include __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-5 col-lg-4">
    <div class="card shadow-sm border-0 mt-5">
      <div class="card-body p-4">
        <h4 class="card-title mb-3 fw-bold"><i class="bi bi-shield-lock"></i> Admin Login</h4>
        <?php if ($error): ?>
          <div class="alert alert-danger py-2"><?= clean($error) ?></div>
        <?php endif; ?>
        <form method="post" autocomplete="off">
          <div class="mb-3">
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-control" required autofocus>
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required>
          </div>
          <button class="btn btn-dark w-100"><i class="bi bi-box-arrow-in-right"></i> Login</button>
        </form>
        <hr>
        <small class="text-muted d-block">
          Default accounts (run <code>setup_admin.php</code> once):<br>
          <strong>admin</strong> / admin123 &middot;
          <strong>supervisor</strong> / super123
        </small>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
