<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$user = $auth->requireRole('admin');

$expenditure = new Expenditure();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $id      = (int)($_POST['id'] ?? 0);
    $action  = $_POST['action'] ?? '';
    $remarks = trim($_POST['remarks'] ?? '');
    if ($id > 0 && in_array($action, ['approve','reject'], true)) {
        if ($action === 'approve') {
            $expenditure->approve($id, (int)$user['id'], $remarks ?: null);
            flash('exp', 'Expenditure #' . $id . ' approved.', 'success');
        } else {
            $expenditure->reject($id, (int)$user['id'], $remarks ?: null);
            flash('exp', 'Expenditure #' . $id . ' rejected.', 'warning');
        }
        redirect(BASE_URL . '/admin/approvals.php');
    }
}

$statusFilter = $_GET['status'] ?? 'pending';
$filters = ['status' => $statusFilter];
if (!empty($_GET['head'])) $filters['head'] = $_GET['head'];
$rows = $expenditure->listAll($filters);

$pageTitle = 'Approvals';
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Expenditure Approvals</h1>
        <p class="page-sub">Review and approve or reject operator submissions.</p>
    </div>
</div>

<div class="card app-card mb-3">
    <div class="card-body">
        <form class="row g-2" method="get">
            <div class="col-md-4">
                <input type="text" class="form-control" name="head" value="<?= e($_GET['head'] ?? '') ?>" placeholder="Filter by head / name">
            </div>
            <div class="col-md-3">
                <select class="form-select" name="status" data-testid="approval-status-filter">
                    <?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', '' => 'All'] as $v => $l): ?>
                        <option value="<?= $v ?>" <?= $statusFilter === $v ? 'selected' : '' ?>><?= $l ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-outline-primary w-100" type="submit"><i class="bi bi-funnel me-1"></i>Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="card app-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>#</th><th>Date</th><th>Head</th><th>Operator</th><th>Amount</th><th>Bill</th><th>Status</th><th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody data-testid="approvals-list">
            <?php if (empty($rows)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No records.</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td>#<?= (int)$r['id'] ?></td>
                        <td><?= e(date('d M Y', strtotime($r['expenditure_date']))) ?></td>
                        <td><strong><?= e($r['head']) ?></strong>
                            <?php if (!empty($r['description'])): ?><br><small class="text-muted"><?= e($r['description']) ?></small><?php endif; ?>
                        </td>
                        <td><?= e($r['operator_name'] ?? '—') ?></td>
                        <td><?= money((float)$r['amount']) ?></td>
                        <td>
                            <?php if ($r['bill_file']): ?>
                                <a href="<?= e(billUrl($r['bill_file'])) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-file-earmark"></i> View
                                </a>
                            <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                        </td>
                        <td><?= statusBadge($r['status']) ?></td>
                        <td class="text-end">
                            <?php if ($r['status'] === 'pending'): ?>
                                <button class="btn btn-sm btn-success" data-testid="approve-btn-<?= (int)$r['id'] ?>"
                                        onclick="openAction(<?= (int)$r['id'] ?>, 'approve')">Approve</button>
                                <button class="btn btn-sm btn-outline-danger" data-testid="reject-btn-<?= (int)$r['id'] ?>"
                                        onclick="openAction(<?= (int)$r['id'] ?>, 'reject')">Reject</button>
                            <?php else: ?>
                                <small class="text-muted"><?= $r['approved_at'] ? e(date('d M Y', strtotime($r['approved_at']))) : '' ?></small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Approve/Reject Modal -->
<div class="modal fade" id="actionModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="actId">
            <input type="hidden" name="action" id="actAction">
            <div class="modal-header">
                <h5 class="modal-title" id="actTitle">Confirm</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label class="form-label">Remarks (optional)</label>
                <textarea name="remarks" class="form-control" rows="3" data-testid="remarks-input"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="actSubmit" data-testid="confirm-action">Confirm</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAction(id, action) {
    document.getElementById('actId').value = id;
    document.getElementById('actAction').value = action;
    document.getElementById('actTitle').innerText = action === 'approve' ? 'Approve Expenditure #' + id : 'Reject Expenditure #' + id;
    var btn = document.getElementById('actSubmit');
    btn.className = 'btn ' + (action === 'approve' ? 'btn-success' : 'btn-danger');
    btn.innerText = action === 'approve' ? 'Approve' : 'Reject';
    new bootstrap.Modal(document.getElementById('actionModal')).show();
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
