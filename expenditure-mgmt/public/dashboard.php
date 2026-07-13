<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = $auth->requireLogin();

$expenditure = new Expenditure();
$stats = $expenditure->dashboardStats($user['role'] === 'operator' ? (int)$user['id'] : null);

$recent = $expenditure->listAll(
    $user['role'] === 'operator'
        ? ['operator_id' => $user['id']]
        : []
);
$recent = array_slice($recent, 0, 8);

$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title" data-testid="dashboard-title">Welcome, <?= e($user['name']) ?></h1>
        <p class="page-sub">Here's what's happening in your workspace today.</p>
    </div>
    <div class="page-actions">
        <?php if ($user['role'] === 'operator'): ?>
            <a href="<?= e(BASE_URL) ?>/operator/add_expenditure.php" class="btn btn-primary" data-testid="dashboard-add-btn">
                <i class="bi bi-plus-lg me-1"></i> New Expenditure
            </a>
        <?php else: ?>
            <a href="<?= e(BASE_URL) ?>/admin/approvals.php" class="btn btn-primary">
                <i class="bi bi-check2-square me-1"></i> Review Approvals
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 stats-row">
    <div class="col-6 col-lg-3">
        <div class="stat-card stat-total">
            <div class="stat-label">Total Entries</div>
            <div class="stat-value" data-testid="stat-total"><?= (int)($stats['total'] ?? 0) ?></div>
            <div class="stat-hint"><i class="bi bi-collection"></i> all-time</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card stat-pending">
            <div class="stat-label">Pending Approval</div>
            <div class="stat-value" data-testid="stat-pending"><?= (int)($stats['pending_count'] ?? 0) ?></div>
            <div class="stat-hint"><i class="bi bi-clock-history"></i> awaiting admin</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card stat-approved">
            <div class="stat-label">Approved Amount</div>
            <div class="stat-value" data-testid="stat-approved"><?= money((float)($stats['approved_amount'] ?? 0)) ?></div>
            <div class="stat-hint"><i class="bi bi-check2-circle"></i> <?= (int)($stats['approved_count'] ?? 0) ?> entries</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card stat-unpaid">
            <div class="stat-label">Unpaid Amount</div>
            <div class="stat-value" data-testid="stat-unpaid"><?= money((float)($stats['unpaid_amount'] ?? 0)) ?></div>
            <div class="stat-hint"><i class="bi bi-exclamation-circle"></i> <?= (int)($stats['unpaid_count'] ?? 0) ?> pending payments</div>
        </div>
    </div>
</div>

<div class="card app-card mt-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-clock me-2"></i>Recent Expenditures</h5>
        <?php if ($user['role'] === 'operator'): ?>
            <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/operator/my_expenditures.php">View all</a>
        <?php else: ?>
            <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/admin/approvals.php">View all</a>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Head</th>
                    <th>Amount</th>
                    <th>Operator</th>
                    <th>Status</th>
                    <th>Payment</th>
                </tr>
            </thead>
            <tbody data-testid="recent-list">
                <?php if (empty($recent)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No expenditures yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($recent as $r): ?>
                        <tr>
                            <td><?= e(date('d M Y', strtotime($r['expenditure_date']))) ?></td>
                            <td><strong><?= e($r['head']) ?></strong></td>
                            <td><?= money((float)$r['amount']) ?></td>
                            <td><?= e($r['operator_name'] ?? '—') ?></td>
                            <td><?= statusBadge($r['status']) ?></td>
                            <td><?= $r['status'] === 'approved' ? statusBadge($r['payment_status']) : '<span class="text-muted">—</span>' ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
