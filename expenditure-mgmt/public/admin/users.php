<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$user = $auth->requireRole('admin');

$userModel = new User();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $name  = trim($_POST['name']  ?? '');
        $email = trim($_POST['email'] ?? '');
        $pwd   = $_POST['password']   ?? '';
        $role  = $_POST['role']       ?? '';

        if ($name === '' || $email === '' || $pwd === '') $errors[] = 'All fields are required.';
        if (!in_array($role, ['admin','operator'], true)) $errors[] = 'Invalid role.';
        if (strlen($pwd) < 6)                             $errors[] = 'Password must be at least 6 characters.';
        if ($userModel->findByEmail($email))              $errors[] = 'A user with this email already exists.';
        if (empty($errors)) {
            $userModel->create($name, $email, $pwd, $role);
            flash('user', 'User created successfully.', 'success');
            redirect(BASE_URL . '/admin/users.php');
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$user['id']) {
            flash('user', "You can't delete your own account.", 'danger');
        } else {
            $userModel->delete($id);
            flash('user', 'User deleted.', 'success');
        }
        redirect(BASE_URL . '/admin/users.php');
    }
}

$users = $userModel->all();

$pageTitle = 'Users';
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title">User Management</h1>
        <p class="page-sub">Create admins and operators.</p>
    </div>
    <div class="page-actions">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createModal" data-testid="create-user-btn">
            <i class="bi bi-person-plus me-1"></i> New User
        </button>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="card app-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Created</th><th class="text-end">Actions</th></tr></thead>
            <tbody data-testid="users-list">
            <?php foreach ($users as $u): ?>
                <tr>
                    <td>#<?= (int)$u['id'] ?></td>
                    <td><?= e($u['name']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><span class="badge <?= $u['role'] === 'admin' ? 'bg-primary' : 'bg-info text-dark' ?>"><?= e(ucfirst($u['role'])) ?></span></td>
                    <td><?= e(date('d M Y', strtotime($u['created_at']))) ?></td>
                    <td class="text-end">
                        <?php if ((int)$u['id'] !== (int)$user['id']): ?>
                            <form method="post" class="d-inline" onsubmit="return confirm('Delete this user?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger" data-testid="delete-user-<?= (int)$u['id'] ?>"><i class="bi bi-trash"></i></button>
                            </form>
                        <?php else: ?><span class="text-muted small">You</span><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="createModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <div class="modal-header"><h5 class="modal-title">Create user</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Name</label>
                    <input class="form-control" name="name" required data-testid="new-user-name"></div>
                <div class="mb-3"><label class="form-label">Email</label>
                    <input class="form-control" type="email" name="email" required data-testid="new-user-email"></div>
                <div class="mb-3"><label class="form-label">Password</label>
                    <input class="form-control" type="password" name="password" required minlength="6" data-testid="new-user-password"></div>
                <div class="mb-3"><label class="form-label">Role</label>
                    <select name="role" class="form-select" required data-testid="new-user-role">
                        <option value="operator">Operator</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" data-testid="save-new-user">Create</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
