<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$user = $auth->requireRole('operator');

$expenditure = new Expenditure();

$filters = [
    'operator_id' => $user['id'],
    'status'      => $_GET['status'] ?? '',
    'head'        => $_GET['head'] ?? '',
];
$rows = $expenditure->listAll(array_filter($filters, fn($v) => $v !== ''));

$pageTitle = 'My Expenditures';
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title">My Expenditures</h1>
        <p class="page-sub">Track your submissions and their approval status.</p>
    </div>
    <div class="page-actions">
        <a href="<?= e(BASE_URL) ?>/operator/add_expenditure.php" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> New Expenditure
        </a>
    </div>
</div>

<div class="card app-card mb-3">
    <div class="card-body">
        <form class="row g-2" method="get">
            <div class="col-md-4">
                <input type="text" class="form-control" name="head" value="<?= e($_GET['head'] ?? '') ?>" placeholder="Search by head / name" data-testid="filter-head">
            </div>
            <div class="col-md-3">
                <select class="form-select" name="status" data-testid="filter-status">
                    <option value="">All statuses</option>
                    <?php foreach (['pending','approved','rejected'] as $s): ?>
                        <option value="<?= $s ?>" <?= ($_GET['status'] ?? '') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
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
                    <th>#</th><th>Date</th><th>Head</th><th>Amount</th><th>Bill</th><th>Status</th><th>Payment</th><th>Admin Remarks</th>
                </tr>
            </thead>
            <tbody data-testid="expenditures-list">
                <?php if (empty($rows)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">No expenditures found.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td>#<?= (int)$r['id'] ?></td>
                            <td><?= e(date('d M Y', strtotime($r['expenditure_date']))) ?></td>
                            <td><strong><?= e($r['head']) ?></strong>
                                <?php if (!empty($r['description'])): ?><br><small class="text-muted"><?= e($r['description']) ?></small><?php endif; ?>
                            </td>
                            <td><?= money((float)$r['amount']) ?></td>
                            <td>
                                <?php if ($r['bill_file']): ?>
                                    <a href="<?= e(billUrl($r['bill_file'])) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-file-earmark"></i> View
                                    </a>
                                <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                            </td>
                            <td><?= statusBadge($r['status']) ?></td>
                            <td><?= $r['status'] === 'approved' ? statusBadge($r['payment_status']) : '<span class="text-muted">—</span>' ?></td>
                            <td><small><?= e($r['admin_remarks'] ?? '') ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
