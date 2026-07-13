<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$user = $auth->requireRole('operator');

$expenditure = new Expenditure();
$rows = $expenditure->listAll([
    'operator_id'    => $user['id'],
    'status'         => 'approved',
    'payment_status' => 'pending',
]);

$total = array_sum(array_map(fn($r) => (float)$r['amount'], $rows));

$pageTitle = 'Pending Payments';
include __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Pending Payment Notices</h1>
        <p class="page-sub">Approved expenditures that are awaiting payment from the admin.</p>
    </div>
    <div class="page-actions">
        <div class="pending-total">
            <span class="label">Total pending</span>
            <strong data-testid="total-pending"><?= money($total) ?></strong>
        </div>
    </div>
</div>

<?php if (empty($rows)): ?>
    <div class="empty-state">
        <i class="bi bi-check2-circle text-success"></i>
        <h4>All caught up!</h4>
        <p>You have no pending payments.</p>
    </div>
<?php else: ?>
    <div class="card app-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th><th>Date</th><th>Head</th><th>Amount</th><th>Approved On</th><th>Status</th>
                    </tr>
                </thead>
                <tbody data-testid="pending-list">
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td>#<?= (int)$r['id'] ?></td>
                        <td><?= e(date('d M Y', strtotime($r['expenditure_date']))) ?></td>
                        <td><strong><?= e($r['head']) ?></strong></td>
                        <td><?= money((float)$r['amount']) ?></td>
                        <td><?= $r['approved_at'] ? e(date('d M Y', strtotime($r['approved_at']))) : '—' ?></td>
                        <td><span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Payment Pending</span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
