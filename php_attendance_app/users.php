<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_login();

$msg = '';
$err = '';

// Add user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $name = trim($_POST['name'] ?? '');
    $role = $_POST['role'] ?? 'General';
    if (!$name) {
        $err = 'Name required.';
    } elseif (!in_array($role, ['Mistry','Helper','General'], true)) {
        $err = 'Invalid role.';
    } else {
        $photo = null;
        if (!empty($_FILES['photo']['name'])) {
            $photo = save_uploaded_image($_FILES['photo'], 'worker');
        }
        $pdo->prepare("INSERT INTO users (name, role, photo_path) VALUES (?, ?, ?)")
            ->execute([$name, $role, $photo]);
        $msg = 'Worker added.';
    }
}

// Delete user (Admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (($_SESSION['admin_role'] ?? '') !== 'Admin') {
        $err = 'Only Admin can delete.';
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
        $msg = 'Worker deleted.';
    }
}

$users = $pdo->query("SELECT * FROM users ORDER BY name ASC")->fetchAll();
$PAGE_TITLE = 'Manage Workers';
include __DIR__ . '/includes/header.php';
?>
<div class="row">
  <div class="col-lg-4 mb-4">
    <div class="card shadow-sm border-0">
      <div class="card-body">
        <h5 class="card-title fw-bold"><i class="bi bi-person-plus"></i> Add Worker</h5>
        <?php if ($msg): ?><div class="alert alert-success py-2"><?= clean($msg) ?></div><?php endif; ?>
        <?php if ($err): ?><div class="alert alert-danger py-2"><?= clean($err) ?></div><?php endif; ?>
        <form method="post" enctype="multipart/form-data">
          <input type="hidden" name="action" value="add">
          <div class="mb-3">
            <label class="form-label">Name</label>
            <input type="text" name="name" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Role</label>
            <select name="role" class="form-select">
              <option>Mistry</option><option>Helper</option><option>General</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Photo (optional)</label>
            <input type="file" name="photo" accept="image/*" class="form-control">
          </div>
          <button class="btn btn-dark w-100">Save</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card shadow-sm border-0">
      <div class="card-body">
        <h5 class="card-title fw-bold"><i class="bi bi-people"></i> Workers (<?= count($users) ?>)</h5>
        <div class="table-responsive">
          <table class="table table-hover align-middle">
            <thead class="table-light">
              <tr><th>#</th><th>Photo</th><th>Name</th><th>Role</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($users as $i => $u): ?>
              <tr>
                <td><?= $i + 1 ?></td>
                <td>
                  <?php if ($u['photo_path']): ?>
                    <img src="<?= clean($u['photo_path']) ?>" class="rounded" style="width:42px;height:42px;object-fit:cover">
                  <?php else: ?>
                    <span class="badge bg-secondary">No photo</span>
                  <?php endif; ?>
                </td>
                <td><?= clean($u['name']) ?></td>
                <td><span class="badge bg-info text-dark"><?= clean($u['role']) ?></span></td>
                <td>
                  <form method="post" class="d-inline" onsubmit="return confirm('Delete this worker and all their attendance?');">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$users): ?>
              <tr><td colspan="5" class="text-center text-muted">No workers yet</td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
